<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BarOrder;
use App\Models\CashRegister;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\Stay;
use App\Models\User;
use App\Support\Codes;
use App\Support\Money;
use App\Support\Status;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Enregistre un encaissement validé. Idempotent grâce à idempotency_key :
     * un double clic ou un rechargement ne crée jamais deux paiements.
     */
    public function record(User $user, array $d): Payment
    {
        $key = $d['idempotency_key'] ?? null;
        if ($key && ($existing = Payment::where('idempotency_key', $key)->first())) return $existing;

        $amount = Money::int($d['amount'] ?? 0);
        if ($amount <= 0) throw new DomainException('Le montant doit être supérieur à zéro.');
        if (!isset(Status::METHODS[$d['method'] ?? ''])) throw new DomainException('Moyen de paiement invalide.');
        $txRef = isset($d['transaction_reference']) && trim($d['transaction_reference']) !== '' ? strtoupper(trim($d['transaction_reference'])) : null;
        if (in_array($d['method'], Status::MOMO, true) && !$txRef) throw new DomainException('La référence de transaction est obligatoire pour un paiement Mobile Money.');

        try {
            return DB::transaction(function () use ($user, $d, $amount, $key, $txRef) {
                $reservation = null;
                if (!empty($d['stay_id'])) {
                    $stay = Stay::lockForUpdate()->findOrFail($d['stay_id']);
                    $balance = $stay->folio()['balance'];
                    if ($amount > $balance) throw new DomainException('Le montant dépasse le solde restant dû (' . Money::fmt(max(0, $balance)) . ').');
                    $label = 'Séjour ' . $stay->code;
                } elseif (!empty($d['reservation_id'])) {
                    $reservation = Reservation::lockForUpdate()->findOrFail($d['reservation_id']);
                    if (!$reservation->isOpen()) throw new DomainException('Cette réservation n\'accepte plus de paiement.');
                    if ($amount > $reservation->balanceDue()) throw new DomainException('Le montant dépasse le solde de la réservation (' . Money::fmt($reservation->balanceDue()) . ').');
                    $label = 'Réservation ' . $reservation->reference;
                } elseif (!empty($d['bar_order_id'])) {
                    $label = 'Bar ' . BarOrder::findOrFail($d['bar_order_id'])->number;
                } else {
                    throw new DomainException('Paiement sans cible (séjour, réservation ou commande).');
                }

                $payment = Payment::create([
                    'reference' => 'PAY-' . date('ymd') . '-' . Codes::make(5),
                    'stay_id' => $d['stay_id'] ?? null,
                    'reservation_id' => $d['reservation_id'] ?? null,
                    'bar_order_id' => $d['bar_order_id'] ?? null,
                    'amount' => $amount,
                    'method' => $d['method'],
                    'status' => Status::PAY_VERIFIED,
                    'transaction_reference' => $txRef,
                    'idempotency_key' => $key,
                    'received_by' => $user->id,
                    'verified_by' => $user->id,
                    'paid_at' => now(),
                    'notes' => $d['notes'] ?? null,
                ]);
                $this->logCash($payment, $label, $user->id);
                AuditLog::record('payment.recorded', $payment, ['amount' => $amount, 'method' => $d['method']]);
                if ($reservation) app(ReservationService::class)->refreshConfirmation($reservation->fresh());
                return $payment;
            });
        } catch (QueryException $e) {
            if ($key && ($existing = Payment::where('idempotency_key', $key)->first())) return $existing;
            if ($txRef) throw new DomainException('Cette référence de transaction a déjà été enregistrée.');
            throw $e;
        }
    }

    /** Remboursement tracé : ne modifie jamais un paiement existant, crée une sortie de caisse. */
    public function refund(User $user, array $d): Refund
    {
        $amount = Money::int($d['amount'] ?? 0);
        if ($amount <= 0) throw new DomainException('Le montant du remboursement doit être supérieur à zéro.');
        if (trim($d['reason'] ?? '') === '') throw new DomainException('Le motif du remboursement est obligatoire.');
        if (!isset(Status::METHODS[$d['method'] ?? ''])) throw new DomainException('Moyen de remboursement invalide.');

        return DB::transaction(function () use ($user, $d, $amount) {
            if (!empty($d['stay_id'])) {
                $stay = Stay::lockForUpdate()->findOrFail($d['stay_id']);
                $f = $stay->folio();
                $net = $f['paid'] - $f['refunded'];
                if ($amount > $net) throw new DomainException('Le remboursement dépasse le montant net encaissé (' . Money::fmt($net) . ').');
                $label = 'Remboursement séjour ' . $stay->code;
            } elseif (!empty($d['reservation_id'])) {
                $res = Reservation::lockForUpdate()->findOrFail($d['reservation_id']);
                $net = $res->verifiedPaid() - Money::int(Refund::where('reservation_id', $res->id)->sum('amount'));
                if ($amount > $net) throw new DomainException('Le remboursement dépasse le montant net encaissé (' . Money::fmt($net) . ').');
                $label = 'Remboursement réservation ' . $res->reference;
            } elseif (!empty($d['bar_order_id'])) {
                $label = 'Remboursement bar #' . $d['bar_order_id'];
            } else {
                throw new DomainException('Remboursement sans cible.');
            }
            $refund = Refund::create([
                'reference' => 'REF-' . date('ymd') . '-' . Codes::make(5),
                'stay_id' => $d['stay_id'] ?? null, 'reservation_id' => $d['reservation_id'] ?? null,
                'bar_order_id' => $d['bar_order_id'] ?? null, 'payment_id' => $d['payment_id'] ?? null,
                'amount' => $amount, 'method' => $d['method'], 'reason' => $d['reason'], 'user_id' => $user->id,
            ]);
            CashTransaction::create([
                'cash_register_id' => CashRegister::whereNull('closed_at')->latest('id')->value('id'),
                'direction' => 'out', 'method' => $d['method'], 'amount' => $amount,
                'label' => $label, 'refund_id' => $refund->id, 'user_id' => $user->id, 'created_at' => now(),
            ]);
            AuditLog::record('refund.created', $refund, ['amount' => $amount, 'reason' => $d['reason']]);
            return $refund;
        });
    }

    /** Écriture de caisse « entrée » pour un paiement validé. */
    public function logCash(Payment $p, string $label, ?int $userId): void
    {
        CashTransaction::create([
            'cash_register_id' => CashRegister::whereNull('closed_at')->latest('id')->value('id'),
            'direction' => 'in', 'method' => $p->method, 'amount' => $p->amount,
            'label' => $label, 'payment_id' => $p->id, 'user_id' => $userId, 'created_at' => now(),
        ]);
    }
}
