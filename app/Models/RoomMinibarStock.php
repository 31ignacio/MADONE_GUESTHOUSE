<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomMinibarStock extends Model
{
    protected $guarded = [];

    public function room() { return $this->belongsTo(Room::class); }
    public function product() { return $this->belongsTo(MinibarProduct::class, 'minibar_product_id'); }
}
