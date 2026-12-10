<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarCategory extends Model
{
    protected $guarded = [];

    public function products() { return $this->hasMany(BarProduct::class); }
}
