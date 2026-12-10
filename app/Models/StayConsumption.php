<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StayConsumption extends Model
{
    protected $guarded = [];
    protected $casts = ['voided_at' => 'datetime'];

    public function stay() { return $this->belongsTo(Stay::class); }
    public function barOrder() { return $this->belongsTo(BarOrder::class); }
    public function minibarProduct() { return $this->belongsTo(MinibarProduct::class); }
}
