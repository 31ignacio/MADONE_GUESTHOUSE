<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MinibarProduct extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function roomStocks() { return $this->hasMany(RoomMinibarStock::class); }
    public function consumptions() { return $this->hasMany(StayConsumption::class); }
}
