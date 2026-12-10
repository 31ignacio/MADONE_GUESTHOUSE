<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $guarded = [];

    public function reservations() { return $this->hasMany(Reservation::class); }
    public function stays() { return $this->hasMany(Stay::class); }

    public function getFullNameAttribute(): string { return trim($this->last_name . ' ' . $this->first_name); }

    /** Nom abrégé pour les pages publiques (ex. « Jean K. »). */
    public function getMaskedNameAttribute(): string
    {
        return trim($this->first_name . ' ' . mb_substr($this->last_name, 0, 1) . '.');
    }
}
