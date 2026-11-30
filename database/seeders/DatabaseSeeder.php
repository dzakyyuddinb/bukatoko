<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $print = Category::create(['name' => 'Print', 'slug' => 'print', 'icon' => 'printer']);
        $ride = Category::create(['name' => 'Antar Jemput', 'slug' => 'antar-jemput', 'icon' => 'truck']);
        $water = Category::create(['name' => 'Air Minum', 'slug' => 'air-minum', 'icon' => 'water']);

        $s = $print->services()->create([
            'name' => 'Print Dokumen', 'description' => 'Print per lembar.',
        ]);
        $s->prices()->createMany([
            ['label' => 'Kertas dari toko', 'price' => 400, 'unit' => 'lembar'],
            ['label' => 'Bawa kertas sendiri', 'price' => 300, 'unit' => 'lembar'],
        ]);

        $s = $ride->services()->create([
            'name' => 'Antar Jemput Mobil', 'description' => 'Antar jemput atau grab-in memakai mobil.', 'requires_address' => true,
        ]);
        $s->prices()->create(['label' => 'Per kilometer', 'price' => 1700, 'unit' => 'km']);

        $s = $ride->services()->create([
            'name' => 'Antar Jemput Motor', 'description' => 'Antar jemput atau grab-in memakai motor.', 'requires_address' => true,
        ]);
        $s->prices()->createMany([
            ['label' => 'Tarif trip', 'calc_type' => 'trip_km', 'price' => 6000, 'unit' => 'km', 'free_km' => 3, 'extra_price' => 1500],
            ['label' => 'Per kilometer', 'price' => 1500, 'unit' => 'km'],
        ]);

        $s = $water->services()->create(['name' => 'Le Minerale 15 L', 'description' => 'Air mineral galon 15 liter.']);
        $s->prices()->create(['label' => 'Per galon', 'price' => 20000, 'unit' => 'pcs']);

        $s = $water->services()->create(['name' => 'Air Isi Ulang Merk Biru 19 L', 'description' => 'Air isi ulang galon 19 liter.']);
        $s->prices()->create(['label' => 'Per galon', 'price' => 11000, 'unit' => 'pcs']);
    }
}