<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['paid_at' => 'datetime'];

    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function stay() { return $this->belongsTo(Stay::class); }
    public function barOrder() { return $this->belongsTo(BarOrder::class); }
    public function receiver() { return $this->belongsTo(User::class, 'received_by'); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }
}
