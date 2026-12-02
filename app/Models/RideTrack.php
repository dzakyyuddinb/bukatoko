<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RideTrack extends Model
{
    protected $fillable = [
        'order_id', 'service_price_id', 'driver_id', 'status',
        'distance_km', 'duration_seconds',
        'start_lat', 'start_lng', 'end_lat', 'end_lng',
        'route_points', 'started_at', 'ended_at',
    ];

    protected $casts = [
        'distance_km' => 'float',
        'start_lat' => 'float',
        'start_lng' => 'float',
        'end_lat' => 'float',
        'end_lng' => 'float',
        'route_points' => 'array',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function servicePrice(): BelongsTo
    {
        return $this->belongsTo(ServicePrice::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /** Hitung total jarak (km) dari array koordinat [[lat, lng, ...], ...] dengan rumus Haversine. */
    public static function computeDistanceKm(array $points): float
    {
        $meters = 0.0;
        $count = count($points);

        for ($i = 1; $i < $count; $i++) {
            $meters += self::haversineMeters(
                (float) $points[$i - 1][0],
                (float) $points[$i - 1][1],
                (float) $points[$i][0],
                (float) $points[$i][1],
            );
        }

        return round($meters / 1000, 2);
    }

    public static function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1.0, sqrt($a)));
    }

    public function formattedDuration(): string
    {
        $s = (int) $this->duration_seconds;
        $h = intdiv($s, 3600);
        $m = intdiv($s % 3600, 60);
        $sec = $s % 60;

        if ($h > 0) {
            return sprintf('%d jam %02d mnt', $h, $m);
        }

        return sprintf('%d mnt %02d dtk', $m, $sec);
    }
}
