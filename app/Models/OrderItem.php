<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'service_id', 'service_price_id', 'service_name', 'price_label',
        'unit', 'qty', 'unit_price', 'subtotal', 'options',
    ];

    protected $casts = ['options' => 'array', 'qty' => 'float'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}