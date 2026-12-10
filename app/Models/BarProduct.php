<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarProduct extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function category() { return $this->belongsTo(BarCategory::class, 'bar_category_id'); }
    public function movements() { return $this->hasMany(StockMovement::class)->orderByDesc('id'); }

    public function isLow(): bool { return $this->stock_qty <= $this->alert_threshold; }
}
