<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Stay;
use App\Models\User;
use App\Support\Money;
use DomainException;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function nextNumber(string $prefix): string
    {
        $year = date('Y');
        $key = "seq_{$prefix}_{$year}";
        DB::table('settings')->insertOrIgnore(['key' => $key, 'value' => '0', 'created_at' => now(), 'updated_at' => now()]);
        $row = DB::table('settings')->where('key', $key)->lockForUpdate()->first();
        $n = (int) $row->value + 1;
        DB::table('settings')->where('key', $key)->update(['value' => (string) $n]);
        return sprintf('%s-%s-%06d', $prefix, $year, $n);
    }

    /** Émet la facture d'un séjour. Une facture émise n'est jamais modifiée : correction = avoir. */
    public function issueForStay(Stay $stay, User $user): Invoice
    {
        return DB::transaction(function () use ($stay, $user) {
            $stay = Stay::lockForUpdate()->findOrFail($stay->id);
            if ($existing = Invoice::where('stay_id', $stay->id)->where('type', 'invoice')->where('status', 'issued')->first()) return $existing;

            $stay->load(['customer', 'room', 'history.room']);
            $items = [];
            foreach ($stay->history as $h) {
                if ($h->nights > 0) $items[] = ['accommodation', 'Hébergement – Chambre ' . $h->room->number . ' (' . $h->from_date->format('d/m') . ' → ' . $h->to_date->format('d/m/Y') . ')', $h->nights, Money::int($h->rate)];
            }
            $segNights = \App\Support\StayMath::nights($stay->segment_start_date->toDateString(), $stay->end_date->toDateString());
            if ($segNights > 0) $items[] = ['accommodation', 'Hébergement – Chambre ' . $stay->room->number . ' (' . $stay->segment_start_date->format('d/m') . ' → ' . $stay->end_date->format('d/m/Y') . ')', $segNights, Money::int($stay->rate)];

            $cons = $stay->consumptions()->where('status', 'active')->whereNull('invoice_id')->with('barOrder.items')->get();
            foreach ($cons as $c) {
                if ($c->source === 'bar' && $c->barOrder) {
                    foreach ($c->barOrder->items as $it) $items[] = ['bar', 'Bar – ' . $it->name, $it->qty, Money::int($it->unit_price)];
                } elseif ($c->source === 'minibar') {
                    $items[] = ['minibar', 'Réfrigérateur – ' . $c->description, $c->qty, Money::int($c->unit_price)];
                } else {
                    $items[] = ['service', $c->description, $c->qty, Money::int($c->unit_price)];
                }
            }
            $penalty = Money::int($stay->early_departure_penalty);
            if ($penalty > 0) $items[] = ['penalty', 'Pénalité de départ anticipé (' . \App\Support\Money::pct($stay->penalty_pct_applied) . ' % des nuits restantes)', 1, $penalty];

            $total = array_sum(array_map(fn ($i) => $i[2] * $i[3], $items));
            if ($total !== $stay->folio()['billed']) throw new DomainException('Incohérence de facturation : le total de la facture diffère du compte du séjour.');

            $inv = Invoice::create([
                'number' => $this->nextNumber('FAC'), 'type' => 'invoice', 'stay_id' => $stay->id, 'customer_id' => $stay->customer_id,
                'status' => 'issued', 'total' => $total, 'issued_at' => now(), 'issued_by' => $user->id,
                'snapshot' => [
                    'customer' => $stay->customer->full_name, 'phone' => $stay->customer->phone,
                    'room' => $stay->room->label, 'stay_code' => $stay->code,
                    'check_in' => $stay->check_in_at->format('d/m/Y H:i'),
                    'check_out' => ($stay->actual_check_out_at ?? now())->format('d/m/Y H:i'),
                    'nights' => $stay->nights_consumed ?? $stay->nights_booked,
                ],
            ]);
            foreach ($items as [$kind, $desc, $qty, $unit]) {
                $inv->items()->create(['kind' => $kind, 'description' => $desc, 'qty' => $qty, 'unit_price' => $unit, 'total' => $qty * $unit]);
            }
            $cons->each->update(['invoice_id' => $inv->id]);
            AuditLog::record('invoice.issued', $inv, ['total' => $total]);
            return $inv;
        });
    }

    /** Annulation par avoir : l'original est marqué annulé, un avoir (montants négatifs) est créé. */
    public function void(Invoice $invoice, User $user, string $reason): Invoice
    {
        if (trim($reason) === '') throw new DomainException('Le motif est obligatoire.');
        return DB::transaction(function () use ($invoice, $user, $reason) {
            $inv = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($inv->type !== 'invoice' || $inv->status !== 'issued') throw new DomainException('Cette facture ne peut pas être annulée.');
            $note = Invoice::create([
                'number' => $this->nextNumber('AV'), 'type' => 'credit_note', 'parent_id' => $inv->id, 'stay_id' => $inv->stay_id,
                'customer_id' => $inv->customer_id, 'status' => 'issued', 'total' => -Money::int($inv->total),
                'void_reason' => $reason, 'snapshot' => $inv->snapshot, 'issued_at' => now(), 'issued_by' => $user->id,
            ]);
            foreach ($inv->items as $i) {
                $note->items()->create(['kind' => $i->kind, 'description' => $i->description, 'qty' => $i->qty, 'unit_price' => $i->unit_price, 'total' => -Money::int($i->total)]);
            }
            $inv->update(['status' => 'void', 'void_reason' => $reason]);
            \App\Models\StayConsumption::where('invoice_id', $inv->id)->update(['invoice_id' => null]);
            AuditLog::record('invoice.voided', $inv, ['credit_note' => $note->number, 'reason' => $reason]);
            return $note;
        });
    }
}
