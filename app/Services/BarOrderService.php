<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BarOrder;
use App\Models\BarProduct;
use App\Models\Payment;
use App\Models\Stay;
use App\Models\StayConsumption;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Codes;
use App\Support\Money;
use App\Support\Status;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BarOrderService
{
    public function __construct(private PaymentService $payments) {}

    /**
     * Une commande = une vente = un seul décrément de stock.
     * mode paid_now : encaissée tout de suite. mode charged_to_stay : imputée au compte du séjour
     * (une ligne de consommation, pas un paiement).
     */
    public function create(User $user, array $d): BarOrder
    {
        $token = $d['client_token'] ?? null;
        if ($token && ($ex = BarOrder::where('client_token', $token)->first())) return $ex;

        $lines = [];
        foreach ($d['items'] ?? [] as $it) {
            $pid = (int) ($it['product_id'] ?? 0); $qty = (int) ($it['qty'] ?? 0);
            if ($pid > 0 && $qty > 0) $lines[$pid] = ($lines[$pid] ?? 0) + $qty;
        }
        if (!$lines) throw new DomainException('La commande est vide.');
        $mode = $d['mode'] ?? 'paid_now';
        if (!in_array($mode, ['paid_now', 'charged_to_stay'], true)) throw new DomainException('Mode invalide.');
        if ($mode === 'charged_to_stay' && !$user->hasPermission('bar.charge_room')) throw new DomainException('Vous n\'êtes pas autorisé à imputer sur une chambre.');

        try {
            return DB::transaction(function () use ($user, $d, $lines, $mode, $token) {
                ksort($lines);
                $products = BarProduct::whereIn('id', array_keys($lines))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $stay = null;
                if ($mode === 'charged_to_stay') {
                    $stay = Stay::lockForUpdate()->find($d['stay_id'] ?? 0);
                    if (!$stay || !$stay->isActive()) throw new DomainException('Sélectionnez une chambre actuellement occupée.');
                }
                $total = 0;
                foreach ($lines as $pid => $qty) {
                    $p = $products[$pid] ?? null;
                    if (!$p || !$p->is_active) throw new DomainException('Produit indisponible.');
                    if ($p->stock_qty < $qty) throw new DomainException('Stock insuffisant pour « ' . $p->name . ' » (reste ' . $p->stock_qty . ').');
                    $total += $qty * Money::int($p->price);
                }
                $order = BarOrder::create([
                    'number' => 'BAR-' . date('ymd') . '-' . Codes::make(4), 'client_token' => $token, 'mode' => $mode,
                    'stay_id' => $stay?->id, 'total' => $total, 'status' => 'completed', 'created_by' => $user->id,
                ]);
                $summary = [];
                foreach ($lines as $pid => $qty) {
                    $p = $products[$pid]; $price = Money::int($p->price);
                    $order->items()->create(['bar_product_id' => $pid, 'name' => $p->name, 'qty' => $qty, 'unit_price' => $price, 'total' => $qty * $price]);
                    $p->decrement('stock_qty', $qty);
                    StockMovement::create(['bar_product_id' => $pid, 'type' => 'sale', 'qty' => -$qty, 'balance_after' => $p->stock_qty,
                        'bar_order_id' => $order->id, 'reason' => $order->number, 'user_id' => $user->id, 'created_at' => now()]);
                    $summary[] = $qty . '× ' . $p->name;
                }
                if ($stay) {
                    StayConsumption::create([
                        'stay_id' => $stay->id, 'source' => 'bar', 'bar_order_id' => $order->id,
                        'description' => 'Bar ' . $order->number . ' : ' . implode(', ', $summary),
                        'qty' => 1, 'unit_price' => $total, 'total' => $total, 'created_by' => $user->id,
                    ]);
                } else {
                    $this->payments->record($user, [
                        'bar_order_id' => $order->id, 'amount' => $total, 'method' => $d['method'] ?? 'cash',
                        'transaction_reference' => $d['transaction_reference'] ?? null, 'idempotency_key' => 'bar-order-' . $order->id,
                    ]);
                }
                AuditLog::record('bar.order_created', $order, ['mode' => $mode, 'total' => $total]);
                return $order;
            });
        } catch (QueryException $e) {
            if ($token && ($ex = BarOrder::where('client_token', $token)->first())) return $ex;
            throw $e;
        }
    }

    /** Annulation tracée : stock remis une seule fois, consommation retirée du compte, remboursement si déjà encaissée. */
    public function cancel(User $user, BarOrder $order, string $reason): BarOrder
    {
        if (trim($reason) === '') throw new DomainException('Le motif d\'annulation est obligatoire.');
        return DB::transaction(function () use ($user, $order, $reason) {
            $o = BarOrder::lockForUpdate()->findOrFail($order->id);
            if ($o->status !== 'completed') throw new DomainException('Cette commande est déjà annulée.');

            if ($o->mode === 'charged_to_stay') {
                $c = StayConsumption::lockForUpdate()->where('bar_order_id', $o->id)->first();
                if ($c && $c->invoice_id) throw new DomainException('Cette consommation figure sur une facture émise : annulez d\'abord la facture (avoir).');
                if ($c) $c->update(['status' => 'voided', 'void_reason' => $reason, 'voided_by' => $user->id, 'voided_at' => now()]);
            } else {
                $pay = Payment::where('bar_order_id', $o->id)->where('status', Status::PAY_VERIFIED)->first();
                if ($pay) $this->payments->refund($user, ['bar_order_id' => $o->id, 'payment_id' => $pay->id, 'amount' => $pay->amount, 'method' => $pay->method, 'reason' => 'Annulation commande ' . $o->number . ' : ' . $reason]);
            }

            $items = $o->items()->orderBy('bar_product_id')->get();
            $products = BarProduct::whereIn('id', $items->pluck('bar_product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $it) {
                $p = $products[$it->bar_product_id];
                $p->increment('stock_qty', $it->qty);
                StockMovement::create(['bar_product_id' => $p->id, 'type' => 'sale_cancel', 'qty' => $it->qty, 'balance_after' => $p->stock_qty,
                    'bar_order_id' => $o->id, 'reason' => 'Annulation ' . $o->number, 'user_id' => $user->id, 'created_at' => now()]);
            }
            $o->update(['status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_at' => now(), 'cancelled_by' => $user->id]);
            AuditLog::record('bar.order_cancelled', $o, ['reason' => $reason]);
            return $o;
        });
    }

    public function adjustStock(User $user, BarProduct $product, string $type, int $qty, ?string $reason): void
    {
        if (!in_array($type, ['in', 'out', 'adjust'], true)) throw new DomainException('Type invalide.');
        if ($type !== 'adjust' && $qty < 1) throw new DomainException('Quantité invalide.');
        DB::transaction(function () use ($user, $product, $type, $qty, $reason) {
            $p = BarProduct::lockForUpdate()->findOrFail($product->id);
            $delta = match ($type) { 'in' => $qty, 'out' => -$qty, 'adjust' => $qty - $p->stock_qty };
            if ($p->stock_qty + $delta < 0) throw new DomainException('Le stock ne peut pas être négatif.');
            $p->update(['stock_qty' => $p->stock_qty + $delta]);
            StockMovement::create(['bar_product_id' => $p->id, 'type' => $type, 'qty' => $delta, 'balance_after' => $p->stock_qty,
                'reason' => $reason, 'user_id' => $user->id, 'created_at' => now()]);
            AuditLog::record('stock.' . $type, $p, ['qty' => $delta, 'reason' => $reason]);
        });
    }
}
