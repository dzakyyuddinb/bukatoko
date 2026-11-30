<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePrice extends Model
{
    protected $fillable = ['service_id', 'label', 'calc_type', 'price', 'unit', 'free_km', 'extra_price', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'free_km' => 'float'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Hitung total harga untuk qty tertentu (lembar / km / pcs). */
    public function calculate(float $qty): int
    {
        if ($this->calc_type === 'trip_km') {
            $extra = max(0, $qty - (float) $this->free_km);

            return (int) round($this->price + $extra * (int) $this->extra_price);
        }

        return (int) round($qty * $this->price);
    }

    public function unitPriceFor(float $qty): int
    {
        return $qty > 0 ? (int) round($this->calculate($qty) / $qty) : $this->price;
    }

    public function step(): string
    {
        return '1';
    }

    public function describe(): string
    {
        $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');

        if ($this->calc_type === 'trip_km') {
            $free = rtrim(rtrim(number_format($this->free_km, 2, ',', ''), '0'), ',');

            return $rp($this->price).'/trip sampai '.$free.' km, lebih dari itu +'.$rp($this->extra_price).'/km';
        }

        return $rp($this->price).'/'.$this->unit;
    }
}