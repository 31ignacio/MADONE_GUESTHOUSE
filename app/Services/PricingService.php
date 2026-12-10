<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Setting;
use App\Support\StayMath;
use Carbon\Carbon;
use DomainException;

class PricingService
{
    /** Devis calculé côté serveur : jamais issu des montants du navigateur. */
    public function quote(Room $room, string $in, string $out): array
    {
        $nights = StayMath::nights($in, $out);
        if ($nights < 1) throw new DomainException('La date de départ doit être postérieure à la date d\'arrivée.');
        $rate = $room->currentRate();
        $total = $nights * $rate;
        $deposit = StayMath::deposit($total, $nights, Setting::get('deposit_single_pct'), Setting::get('deposit_multi_pct'));
        return [
            'nights' => $nights, 'rate' => $rate, 'total' => $total,
            'deposit' => $deposit, 'balance' => $total - $deposit,
            'check_in' => Carbon::parse($in)->setTime((int) Setting::get('checkin_hour'), 0),
            'check_out' => Carbon::parse($out)->setTime((int) Setting::get('checkout_hour'), 0),
            'deposit_pct' => $nights <= 1 ? Setting::get('deposit_single_pct') : Setting::get('deposit_multi_pct'),
        ];
    }
}
