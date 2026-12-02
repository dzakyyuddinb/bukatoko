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

    public function formattedQty(): string
    {
        $q = (float) $this->qty;

        return abs($q - round($q)) < 0.0001
            ? (string) (int) round($q)
            : rtrim(rtrim(number_format($q, 2, ',', '.'), '0'), ',');
    }
}