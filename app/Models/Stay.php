<?php

namespace App\Models;

use App\Support\Money;
use App\Support\Status;
use Illuminate\Database\Eloquent\Model;

class Stay extends Model
{
    protected $guarded = [];
    protected $casts = [
        'start_date' => 'date', 'end_date' => 'date', 'segment_start_date' => 'date',
        'check_in_at' => 'datetime', 'expected_check_out_at' => 'datetime', 'actual_check_out_at' => 'datetime',
        'penalty_waived' => 'boolean',
    ];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function room() { return $this->belongsTo(Room::class); }
    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function occupants() { return $this->hasMany(StayOccupant::class); }
    public function history() { return $this->hasMany(StayRoomHistory::class)->orderBy('from_date'); }
    public function events() { return $this->hasMany(StayEvent::class)->orderByDesc('id'); }
    public function consumptions() { return $this->hasMany(StayConsumption::class); }
    public function refunds() { return $this->hasMany(Refund::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }
    public function barOrders() { return $this->hasMany(BarOrder::class); }

    /** Paiements validés rattachés au séjour ou à sa réservation d'origine (sans jamais les dupliquer). */
    public function payments()
    {
        return Payment::where('status', Status::PAY_VERIFIED)->where(function ($q) {
            $q->where('stay_id', $this->id);
            if ($this->reservation_id) $q->orWhere('reservation_id', $this->reservation_id);
        });
    }

    /** Compte du séjour : facturé, payé, remboursé, solde. */
    public function folio(): array
    {
        $cons = $this->consumptions()->where('status', 'active')->get();
        $bar = Money::int($cons->where('source', 'bar')->sum('total'));
        $minibar = Money::int($cons->where('source', 'minibar')->sum('total'));
        $services = Money::int($cons->where('source', 'service')->sum('total'));
        $accommodation = Money::int($this->accommodation_amount);
        $penalty = Money::int($this->early_departure_penalty);
        $billed = $accommodation + $bar + $minibar + $services + $penalty;
        $paid = Money::int($this->payments()->sum('amount'));
        $refunded = Money::int($this->refunds()->sum('amount'));
        return [
            'accommodation' => $accommodation, 'bar' => $bar, 'minibar' => $minibar, 'services' => $services, 'penalty' => $penalty,
            'billed' => $billed, 'paid' => $paid, 'refunded' => $refunded,
            'balance' => $billed - ($paid - $refunded),   // > 0 : reste dû ; < 0 : à rembourser
            'consumptions' => $cons,
        ];
    }

    public function isActive(): bool { return $this->status === Status::STAY_ACTIVE; }
}
