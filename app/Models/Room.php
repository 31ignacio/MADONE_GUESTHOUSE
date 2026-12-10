<?php

namespace App\Models;

use App\Support\Status;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $guarded = [];
    protected $casts = ['amenities' => 'array', 'is_active' => 'boolean'];

    public function type() { return $this->belongsTo(RoomType::class, 'room_type_id'); }
    public function images() { return $this->hasMany(RoomImage::class)->orderByDesc('is_cover')->orderBy('sort'); }
    public function minibarStocks() { return $this->hasMany(RoomMinibarStock::class); }

    /** Tarif applicable (tarif spécial s'il est défini). */
    public function currentRate(): int
    {
        return (int) round((float) ($this->special_price ?? $this->price_per_night));
    }

    public function getLabelAttribute(): string
    {
        return 'Chambre ' . $this->number . ($this->name ? ' · ' . $this->name : '');
    }

    public function isBookable(): bool
    {
        return $this->is_active && !in_array($this->operational_state, Status::notBookable(), true);
    }

    public function coverUrl(): ?string
    {
        $img = $this->images->first();
        return $img?->url();
    }
}
