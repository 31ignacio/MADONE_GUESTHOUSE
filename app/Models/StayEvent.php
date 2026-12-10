<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StayEvent extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['meta' => 'array', 'created_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
}
