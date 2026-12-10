<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

/** Calculs de séjour purs (sans base de données), entièrement testables. */
class StayMath
{
    /** Nombre de nuitées entre deux dates (la nuitée prend fin à l'heure de départ, 12h00). */
    public static function nights(string $in, string $out): int
    {
        $a = (new DateTimeImmutable($in))->setTime(0, 0);
        $b = (new DateTimeImmutable($out))->setTime(0, 0);
        $d = $a->diff($b);
        return $d->invert ? 0 : (int) $d->days;
    }

    /** Acompte : 100 % pour 1 nuit, sinon pourcentage configuré (50 % par défaut). */
    public static function deposit(int $total, int $nights, $singlePct = 100, $multiPct = 50): int
    {
        $pct = $nights <= 1 ? $singlePct : $multiPct;
        return min($total, Money::ceilPercentOf($total, $pct));
    }

    /** Date de départ effective : après l'heure limite (+ tolérance), la nuit commencée est due. */
    public static function effectiveDepartureDate(DateTimeInterface $now, int $checkoutHour = 12, int $graceMinutes = 0): string
    {
        $n = DateTimeImmutable::createFromInterface($now);
        $limit = $n->setTime($checkoutHour, 0)->modify("+{$graceMinutes} minutes");
        return ($n <= $limit ? $n : $n->modify('+1 day'))->format('Y-m-d');
    }

    /** Nuits consommées au départ (minimum 1). */
    public static function consumedNights(string $arrivalDate, DateTimeInterface $now, int $checkoutHour = 12, int $graceMinutes = 0): int
    {
        return max(1, self::nights($arrivalDate, self::effectiveDepartureDate($now, $checkoutHour, $graceMinutes)));
    }

    /** Pénalité de départ anticipé = % de la valeur des nuits restantes. */
    public static function earlyDeparture(int $consumedAmount, int $remainingNights, int $rate, $pct = 25): array
    {
        $remainingValue = $remainingNights * $rate;
        $penalty = Money::percentOf($remainingValue, $pct);
        return [
            'consumed_amount' => $consumedAmount,
            'remaining_nights' => $remainingNights,
            'remaining_value' => $remainingValue,
            'penalty_pct' => $pct,
            'penalty' => $penalty,
            'final_amount' => $consumedAmount + $penalty,
        ];
    }
}
