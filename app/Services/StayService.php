<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Stay;
use App\Models\StayConsumption;
use App\Models\StayEvent;
use App\Models\StayRoomHistory;
use App\Models\User;
use App\Support\Codes;
use App\Support\Money;
use App\Support\Status;
use App\Support\StayMath;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class StayService
{
    public function __construct(
        private AvailabilityService $avail,
        private ReservationService $reservations,
        private PaymentService $payments,
        private InvoiceService $invoices,
    ) {}

    // ------------------------------------------------------------------ CHECK-IN

    /** Le séjour réel commence ici, pas à la réservation. */
    public function checkInReservation(Reservation $res, User $user, array $d = []): Stay
    {
        return DB::transaction(function () use ($res, $user, $d) {
            $roomId = (int) ($d['room_id'] ?? $res->room_id);
            $room = Room::whereKey($roomId)->lockForUpdate()->firstOrFail();
            $res = Reservation::lockForUpdate()->findOrFail($res->id);

            if ($res->status !== Status::CONFIRMED) throw new DomainException('Réservation non confirmée : validez le paiement ou encaissez l\'acompte avant le check-in.');
            if ($res->check_in_date->gt(today())) throw new DomainException('L\'arrivée est prévue le ' . $res->check_in_date->format('d/m/Y') . '.');
            if ($res->check_out_date->lte(today())) throw new DomainException('La période de cette réservation est dépassée.');
            $this->assertRoomReady($room);
            if (!$this->avail->roomIsFree($room->id, $res->check_in_date->toDateString(), $res->check_out_date->toDateString(), $res->id)) {
                throw new DomainException('La chambre n\'est pas libre (séjour en cours ou autre réservation).');
            }

            $stay = $this->createStay($user, $res->customer_id, $room, $res->check_in_date->toDateString(),
                $res->check_out_date->toDateString(), (int) round((float) $res->unit_price), (int) $res->guests_count, $d, $res->id);
            $res->update(['status' => Status::CHECKED_IN, 'room_id' => $room->id]);
            return $stay;
        });
    }

    public function checkInWalkIn(User $user, array $d): Stay
    {
        return DB::transaction(function () use ($user, $d) {
            $room = Room::whereKey($d['room_id'])->lockForUpdate()->firstOrFail();
            $this->assertRoomReady($room);
            $start = today()->toDateString();
            $end = today()->addDays((int) $d['nights'])->toDateString();
            if ((int) $d['guests_count'] > $room->capacity) throw new DomainException('Capacité maximale : ' . $room->capacity . ' personne(s).');
            if (!$this->avail->roomIsFree($room->id, $start, $end)) throw new DomainException('Cette chambre n\'est pas libre sur cette période.');
            $customer = $this->reservations->findOrCreateCustomer($d);
            return $this->createStay($user, $customer->id, $room, $start, $end, $room->currentRate(), (int) $d['guests_count'], $d, null);
        });
    }

    private function assertRoomReady(Room $room): void
    {
        if (!$room->is_active || in_array($room->operational_state, Status::notBookable(), true)) throw new DomainException('Cette chambre est indisponible (maintenance ou hors service).');
        if ($room->operational_state !== Status::CLEAN) throw new DomainException('La chambre n\'est pas prête (état : ' . Status::label($room->operational_state) . '). Marquez-la « propre » après nettoyage.');
    }

    private function createStay(User $user, int $customerId, Room $room, string $start, string $end, int $rate, int $guests, array $d, ?int $reservationId): Stay
    {
        $nights = StayMath::nights($start, $end);
        $stay = Stay::create([
            'code' => 'S' . date('ymd') . '-' . Codes::make(4),
            'reservation_id' => $reservationId, 'customer_id' => $customerId, 'room_id' => $room->id,
            'start_date' => $start, 'end_date' => $end, 'segment_start_date' => $start,
            'check_in_at' => now(), 'expected_check_out_at' => Carbon::parse($end)->setTime((int) Setting::get('checkout_hour'), 0),
            'nights_booked' => $nights, 'rate' => $rate, 'accommodation_amount' => $nights * $rate,
            'guests_count' => $guests, 'status' => Status::STAY_ACTIVE, 'notes' => $d['notes'] ?? null,
            'checked_in_by' => $user->id,
        ]);
        $stay->update(['ticket_number' => sprintf('TK-%s-%05d', date('ymd'), $stay->id)]);
        foreach (array_filter($d['occupants'] ?? []) as $name) {
            if (trim($name) !== '') $stay->occupants()->create(['full_name' => trim($name)]);
        }
        $this->event($stay, $user, 'check_in', 'Check-in effectué en ' . $room->label);
        AuditLog::record('stay.check_in', $stay, ['room' => $room->number]);
        return $stay;
    }

    // ------------------------------------------------------------------ MODIFICATIONS

    public function recalc(Stay $stay): Stay
    {
        $hist = Money::int($stay->history()->sum('amount'));
        $seg = StayMath::nights($stay->segment_start_date->toDateString(), $stay->end_date->toDateString());
        $stay->update([
            'accommodation_amount' => $hist + $seg * Money::int($stay->rate),
            'nights_booked' => StayMath::nights($stay->start_date->toDateString(), $stay->end_date->toDateString()),
            'expected_check_out_at' => $stay->end_date->copy()->setTime((int) Setting::get('checkout_hour'), 0),
        ]);
        return $stay;
    }

    public function extend(Stay $stay, User $user, string $newEnd, ?int $newRoomId = null): Stay
    {
        return DB::transaction(function () use ($stay, $user, $newEnd, $newRoomId) {
            $roomIds = array_unique(array_filter([$stay->room_id, $newRoomId]));
            sort($roomIds);
            $lockedRooms = Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $stay = Stay::lockForUpdate()->findOrFail($stay->id);
            if (!$stay->isActive()) throw new DomainException('Séjour terminé.');
            $old = $stay->end_date->toDateString();
            if ($newEnd <= $old) throw new DomainException('La nouvelle date de départ doit être postérieure à ' . $stay->end_date->format('d/m/Y') . '.');
            $from = max($old, today()->toDateString());

            $oldRoom = $lockedRooms->get($stay->room_id);
            if (!$oldRoom) throw new DomainException('La chambre du séjour a changé. Rechargez la page et réessayez.');

            $newRoom = $oldRoom;
            if ($newRoomId !== null) {
                if ($newRoomId === $oldRoom->id) throw new DomainException('Choisissez une autre chambre.');
                $newRoom = $lockedRooms->get($newRoomId);
                if (!$newRoom) throw new DomainException('La chambre choisie n\'existe plus.');
                $this->assertRoomReady($newRoom);
                if ($newRoom->capacity < $stay->guests_count) throw new DomainException('La chambre choisie ne peut pas accueillir tous les occupants.');
                if (!$this->avail->roomIsFree($newRoom->id, today()->toDateString(), $newEnd, null, $stay->id)) {
                    throw new DomainException('La chambre choisie n\'est plus disponible pour toute la période. Choisissez-en une autre.');
                }
            } elseif (!$this->avail->roomIsFree($oldRoom->id, $from, $newEnd, null, $stay->id)) {
                throw new DomainException('La chambre actuelle n\'est pas disponible jusqu\'à cette date. Choisissez une chambre de remplacement proposée.');
            }

            if ($newRoom->id !== $oldRoom->id) {
                $today = today()->toDateString();
                $segmentStart = $stay->segment_start_date->toDateString();
                $nights = StayMath::nights($segmentStart, $today);
                StayRoomHistory::create([
                    'stay_id' => $stay->id, 'room_id' => $oldRoom->id, 'rate' => $stay->rate,
                    'from_date' => $segmentStart, 'to_date' => $today, 'nights' => $nights,
                    'amount' => $nights * Money::int($stay->rate),
                    'reason' => 'Changement de chambre lors de la prolongation', 'user_id' => $user->id,
                ]);
                $stay->update([
                    'room_id' => $newRoom->id,
                    'rate' => $newRoom->currentRate(),
                    'segment_start_date' => $today,
                ]);
                $oldRoom->update(['operational_state' => Status::TO_CLEAN]);
                $this->event($stay, $user, 'room_change', 'Changement de chambre lors de la prolongation : ' . $oldRoom->number . ' → ' . $newRoom->number);
                AuditLog::record('stay.room_changed', $stay, ['from' => $oldRoom->number, 'to' => $newRoom->number, 'reason' => 'prolongation']);
            }

            $stay->update(['end_date' => $newEnd]);
            $this->recalc($stay);
            if ($stay->reservation_id) {
                $reservation = Reservation::whereKey($stay->reservation_id)->lockForUpdate()->firstOrFail();
                $reservation->update([
                    'room_id' => $stay->room_id,
                    'check_out_date' => $newEnd,
                    'check_out_at' => Carbon::parse($newEnd)->setTime((int) Setting::get('checkout_hour'), 0),
                    'nights' => $stay->nights_booked,
                    'total_amount' => $stay->accommodation_amount,
                ]);
            }
            $this->event($stay, $user, 'extension', 'Prolongation du ' . Carbon::parse($old)->format('d/m/Y') . ' au ' . Carbon::parse($newEnd)->format('d/m/Y'));
            AuditLog::record('stay.extended', $stay, ['from' => $old, 'to' => $newEnd, 'room_id' => $stay->room_id]);
            return $stay;
        });
    }

    public function changeRoom(Stay $stay, User $user, int $newRoomId, ?string $reason = null): Stay
    {
        return DB::transaction(function () use ($stay, $user, $newRoomId, $reason) {
            $ids = array_unique([$stay->room_id, $newRoomId]); sort($ids);
            $rooms = Room::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $stay = Stay::lockForUpdate()->findOrFail($stay->id);
            if (!$stay->isActive()) throw new DomainException('Séjour terminé.');
            if ($newRoomId === $stay->room_id) throw new DomainException('Choisissez une autre chambre.');
            $new = $rooms[$newRoomId]; $old = $rooms[$stay->room_id];
            $this->assertRoomReady($new);
            $today = today()->toDateString();
            $until = max($stay->end_date->toDateString(), Carbon::parse($today)->addDay()->toDateString());
            if (!$this->avail->roomIsFree($new->id, $today, $until, null, $stay->id)) throw new DomainException('La nouvelle chambre n\'est pas libre jusqu\'à la fin du séjour.');

            $segStart = $stay->segment_start_date->toDateString();
            $nights = StayMath::nights($segStart, $today);
            StayRoomHistory::create([
                'stay_id' => $stay->id, 'room_id' => $old->id, 'rate' => $stay->rate, 'from_date' => $segStart, 'to_date' => $today,
                'nights' => $nights, 'amount' => $nights * Money::int($stay->rate), 'reason' => $reason, 'user_id' => $user->id,
            ]);
            $stay->update(['room_id' => $new->id, 'rate' => $new->currentRate(), 'segment_start_date' => $today]);
            $old->update(['operational_state' => Status::TO_CLEAN]);
            $this->recalc($stay);
            $this->event($stay, $user, 'room_change', 'Changement de chambre : ' . $old->number . ' → ' . $new->number . ($reason ? ' (' . $reason . ')' : ''));
            AuditLog::record('stay.room_changed', $stay, ['from' => $old->number, 'to' => $new->number]);
            return $stay;
        });
    }

    public function addService(Stay $stay, User $user, string $description, int $qty, int $unitPrice): StayConsumption
    {
        if (!$stay->isActive()) throw new DomainException('Séjour terminé.');
        if ($qty < 1 || $unitPrice < 0 || trim($description) === '') throw new DomainException('Prestation invalide.');
        $c = StayConsumption::create([
            'stay_id' => $stay->id, 'source' => 'service', 'description' => $description, 'qty' => $qty,
            'unit_price' => $unitPrice, 'total' => $qty * $unitPrice, 'created_by' => $user->id,
        ]);
        $this->event($stay, $user, 'service', 'Prestation ajoutée : ' . $description . ' × ' . $qty);
        AuditLog::record('stay.service_added', $c, ['total' => $qty * $unitPrice]);
        return $c;
    }

    public function voidService(StayConsumption $c, User $user, string $reason): void
    {
        if ($c->source !== 'service') throw new DomainException('Une consommation du bar s\'annule depuis la commande du bar.');
        if ($c->invoice_id) throw new DomainException('Cette ligne est déjà facturée : passez par un avoir.');
        if (trim($reason) === '') throw new DomainException('Motif obligatoire.');
        $c->update(['status' => 'voided', 'void_reason' => $reason, 'voided_by' => $user->id, 'voided_at' => now()]);
        $this->event($c->stay, $user, 'service_void', 'Prestation annulée : ' . $c->description . ' (' . $reason . ')');
        AuditLog::record('stay.service_voided', $c, ['reason' => $reason]);
    }

    // ------------------------------------------------------------------ CHECK-OUT

    /** Aperçu du départ : nuits consommées, pénalité éventuelle, solde estimé. Aucune écriture. */
    public function previewCheckout(Stay $stay, ?Carbon $now = null): array
    {
        $now ??= now();
        $eff = StayMath::effectiveDepartureDate($now, (int) Setting::get('checkout_hour'), (int) Setting::get('late_checkout_grace_minutes'));
        $start = $stay->start_date->toDateString();
        $out = $stay->end_date->toDateString();
        $billingEnd = max($eff, Carbon::parse($start)->addDay()->toDateString());
        $segStart = $stay->segment_start_date->toDateString();
        $hist = Money::int($stay->history()->sum('amount'));
        $rate = Money::int($stay->rate);
        $accommodation = $hist + StayMath::nights($segStart, $billingEnd) * $rate;
        $type = $billingEnd < $out ? 'early' : ($billingEnd > $out ? 'overstay' : 'normal');
        $pct = Setting::get('early_departure_penalty_pct');
        $early = null; $penalty = 0;
        if ($type === 'early') {
            $early = StayMath::earlyDeparture($accommodation, StayMath::nights($billingEnd, $out), $rate, $pct);
            $penalty = $early['penalty'];
        }
        $f = $stay->folio();
        $billed = $accommodation + $f['bar'] + $f['minibar'] + $f['services'] + $penalty;
        return [
            'type' => $type, 'billing_end' => $billingEnd, 'planned_end' => $out,
            'nights_booked' => $stay->nights_booked, 'nights_consumed' => StayMath::nights($start, $billingEnd),
            'extra_nights' => $type === 'overstay' ? StayMath::nights($out, $billingEnd) : 0,
            'accommodation' => $accommodation, 'early' => $early, 'penalty' => $penalty, 'penalty_pct' => $pct,
            'bar' => $f['bar'], 'minibar' => $f['minibar'], 'services' => $f['services'], 'billed' => $billed,
            'paid' => $f['paid'], 'refunded' => $f['refunded'],
            'balance' => $billed - ($f['paid'] - $f['refunded']),
        ];
    }

    /**
     * Check-out. Options : reason (obligatoire si départ anticipé), waive_penalty (+ permission),
     * pay[] (encaissement immédiat), refund_now + refund_method, allow_debt, idempotency_key.
     */
    public function checkOut(Stay $stay, User $user, array $o = []): Stay
    {
        return DB::transaction(function () use ($stay, $user, $o) {
            $stay = Stay::lockForUpdate()->findOrFail($stay->id);
            if (!$stay->isActive()) throw new DomainException('Ce séjour est déjà terminé.');
            $p = $this->previewCheckout($stay);

            $penalty = 0; $waived = false;
            if ($p['type'] === 'early') {
                if (trim($o['reason'] ?? '') === '') throw new DomainException('La raison du départ anticipé est obligatoire.');
                $waived = !empty($o['waive_penalty']);
                if ($waived && !$user->hasPermission('early_departure.waive')) throw new DomainException('Vous n\'êtes pas autorisé à annuler la pénalité.');
                $penalty = $waived ? 0 : $p['penalty'];
            }
            $stay->update([
                'end_date' => $p['billing_end'],
                'early_departure_penalty' => $penalty,
                'penalty_pct_applied' => $p['type'] === 'early' ? $p['penalty_pct'] : null,
                'penalty_waived' => $waived,
                'early_departure_reason' => $p['type'] === 'early' ? $o['reason'] : null,
            ]);
            $this->recalc($stay);
            $stay->update(['nights_consumed' => $p['nights_consumed']]);

            if (!empty($o['pay']['amount']) && Money::int($o['pay']['amount']) > 0) {
                $this->payments->record($user, array_merge($o['pay'], ['stay_id' => $stay->id]));
            }
            $folio = $stay->fresh()->folio();
            if ($folio['balance'] < 0 && !empty($o['refund_now'])) {
                $this->payments->refund($user, [
                    'stay_id' => $stay->id, 'amount' => -$folio['balance'], 'method' => $o['refund_method'] ?? 'cash',
                    'reason' => $p['type'] === 'early' ? 'Trop-perçu au départ anticipé' : 'Trop-perçu au départ',
                ]);
                $folio = $stay->fresh()->folio();
            }
            if ($folio['balance'] > 0 && empty($o['allow_debt'])) {
                throw new DomainException('Solde restant dû : ' . Money::fmt($folio['balance']) . '. Encaissez-le ou autorisez explicitement la créance.');
            }

            $stay->update(['status' => Status::STAY_OUT, 'actual_check_out_at' => now(), 'checked_out_by' => $user->id]);
            Room::whereKey($stay->room_id)->update(['operational_state' => Status::TO_CLEAN]);
            if ($stay->reservation_id) Reservation::whereKey($stay->reservation_id)->update(['status' => Status::COMPLETED]);

            $msg = 'Check-out (' . $p['nights_consumed'] . ' nuit(s) facturée(s))';
            if ($p['type'] === 'early') $msg .= ' — départ anticipé : ' . $p['early']['remaining_nights'] . ' nuit(s) restante(s), pénalité ' . Money::fmt($penalty) . ($waived ? ' (annulée)' : '') . ' — ' . $o['reason'];
            if ($p['type'] === 'overstay') $msg .= ' — dépassement : ' . $p['extra_nights'] . ' nuit(s) supplémentaire(s)';
            $this->event($stay, $user, 'check_out', $msg, ['preview' => $p]);
            AuditLog::record('stay.check_out', $stay, ['type' => $p['type'], 'penalty' => $penalty, 'balance' => $folio['balance']]);

            $this->invoices->issueForStay($stay->fresh(), $user);
            return $stay->fresh();
        });
    }

    public function event(Stay $stay, ?User $user, string $type, string $description, array $meta = []): void
    {
        StayEvent::create(['stay_id' => $stay->id, 'type' => $type, 'description' => $description, 'meta' => $meta ?: null, 'user_id' => $user?->id, 'created_at' => now()]);
    }
}
