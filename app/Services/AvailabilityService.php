<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Stay;
use App\Support\Status;

class AvailabilityService
{
    /**
     * Chambres bloquées sur [$start, $end[ (dates Y-m-d). La nuitée finit à 12h00 : deux séjours
     * peuvent donc se suivre le même jour (chevauchement strict A.début < B.fin ET B.début < A.fin).
     */
    public function blockedRoomIds(string $start, string $end, ?int $ignoreReservation = null, ?int $ignoreStay = null): array
    {
        $r = Reservation::query()
            ->where('check_in_date', '<', $end)->where('check_out_date', '>', $start)
            ->where(function ($q) {
                $q->whereIn('status', [Status::TO_VERIFY, Status::CONFIRMED])
                  ->orWhere(fn ($q2) => $q2->where('status', Status::PENDING)->where('expires_at', '>', now()));
            });
        if ($ignoreReservation) $r->where('id', '!=', $ignoreReservation);

        // Séjour actif : occupe la chambre même s'il dépasse sa date de départ (client encore présent).
        $s = Stay::query()->where('status', Status::STAY_ACTIVE)
            ->where('segment_start_date', '<', $end)
            ->whereRaw('GREATEST(end_date, ?) > ?', [today()->addDay()->toDateString(), $start]);
        if ($ignoreStay) $s->where('id', '!=', $ignoreStay);

        return array_values(array_unique(array_merge($r->pluck('room_id')->all(), $s->pluck('room_id')->all())));
    }

    public function roomIsFree(int $roomId, string $start, string $end, ?int $ignoreReservation = null, ?int $ignoreStay = null): bool
    {
        return !in_array($roomId, $this->blockedRoomIds($start, $end, $ignoreReservation, $ignoreStay), true);
    }

    public function availableRooms(string $start, string $end, ?int $guests = null)
    {
        $q = Room::with(['type', 'images'])
            ->where('is_active', true)
            ->whereNotIn('operational_state', Status::notBookable())
            ->whereNotIn('id', $this->blockedRoomIds($start, $end))
            ->orderBy('price_per_night');
        if ($guests) $q->where('capacity', '>=', $guests);
        return $q->get();
    }
}
