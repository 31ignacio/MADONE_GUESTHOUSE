<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarOrder extends Model
{
    protected $guarded = [];
    protected $casts = ['cancelled_at' => 'datetime'];

    public function items() { return $this->hasMany(BarOrderItem::class); }
    public function stay() { return $this->belongsTo(Stay::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function payment() { return $this->hasOne(Payment::class); }
    public function consumption() { return $this->hasOne(StayConsumption::class); }
}
