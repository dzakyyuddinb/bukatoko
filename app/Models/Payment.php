<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'midtrans_order_id', 'transaction_id', 'payment_type',
        'gross_amount', 'transaction_status', 'raw_response', 'paid_at',
    ];

    protected $casts = ['raw_response' => 'array', 'paid_at' => 'datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}