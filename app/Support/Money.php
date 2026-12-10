<?php

namespace App\Support;

/**
 * Montants en FCFA (unités entières). Les colonnes DECIMAL(12,2) stockent ces entiers ;
 * tous les calculs passent par des entiers pour éviter toute erreur de virgule flottante.
 */
class Money
{
    public static function int($v): int
    {
        return (int) round((float) $v);
    }

    public static function fmt($v): string
    {
        return number_format(self::int($v), 0, ',', ' ') . ' FCFA';
    }

    /** Pourcentage -> centièmes de pour cent (25 => 2500, "12.5" => 1250). */
    public static function pct100($pct): int
    {
        return (int) round(((float) $pct) * 100);
    }

    /** x % de $amount, arrondi au FCFA le plus proche (0,5 vers le haut). */
    public static function percentOf(int $amount, $pct): int
    {
        return intdiv($amount * self::pct100($pct) + 5000, 10000);
    }

    /** x % de $amount, arrondi au FCFA supérieur (utilisé pour les acomptes). */
    public static function ceilPercentOf(int $amount, $pct): int
    {
        return intdiv($amount * self::pct100($pct) + 9999, 10000);
    }

    /** Affichage d'un pourcentage : 50 -> "50", "12.50" -> "12.5". */
    public static function pct($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    }
}
