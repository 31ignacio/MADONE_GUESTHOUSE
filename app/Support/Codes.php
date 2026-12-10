<?php

namespace App\Support;

class Codes
{
    /** Code aléatoire lisible (sans caractères ambigus 0/O, 1/I). */
    public static function make(int $len = 6): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < $len; $i++) $out .= $chars[random_int(0, strlen($chars) - 1)];
        return $out;
    }

    public static function token(int $len = 40): string
    {
        return substr(bin2hex(random_bytes((int) ceil($len / 2))), 0, $len);
    }
}
