<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $guarded = [];
    protected $casts = ['snapshot' => 'array', 'issued_at' => 'datetime'];

    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function stay() { return $this->belongsTo(Stay::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function parent() { return $this->belongsTo(Invoice::class, 'parent_id'); }
    public function issuer() { return $this->belongsTo(User::class, 'issued_by'); }
}
