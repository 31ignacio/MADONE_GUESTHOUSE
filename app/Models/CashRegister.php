<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegister extends Model
{
    protected $guarded = [];
    protected $casts = ['opened_at' => 'datetime', 'closed_at' => 'datetime'];

    public function opener() { return $this->belongsTo(User::class, 'opened_by'); }
    public function transactions() { return $this->hasMany(CashTransaction::class); }
}
