<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StayRoomHistory extends Model
{
    protected $table = 'stay_room_history';
    protected $guarded = [];
    protected $casts = ['from_date' => 'date', 'to_date' => 'date'];

    public function room() { return $this->belongsTo(Room::class); }
}
