<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomImage extends Model
{
    protected $guarded = [];
    protected $casts = ['is_cover' => 'boolean'];

    public function url(): string
    {
        return asset('storage/' . ltrim($this->path, '/'));
    }
}
