<?php

namespace App\Models;

use App\Support\Status;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $guarded = [];
    protected $hidden = ['access_code_hash'];
    protected $casts = [
        'check_in_date' => 'date', 'check_out_date' => 'date', 'check_out_at' => 'datetime',
        'expires_at' => 'datetime', 'cancelled_at' => 'datetime',
    ];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function room() { return $this->belongsTo(Room::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function stay() { return $this->hasOne(Stay::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function verifiedPaid(): int
    {
        return (int) round((float) $this->payments()->where('status', Status::PAY_VERIFIED)->sum('amount'));
    }

    public function balanceDue(): int
    {
        return (int) round((float) $this->total_amount) - $this->verifiedPaid();
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [Status::PENDING, Status::TO_VERIFY, Status::CONFIRMED], true);
    }
}
