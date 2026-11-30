<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->default('squares');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('requires_address')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Opsi harga per layanan. calc_type:
        //  per_unit : total = qty x price
        //  trip_km  : qty <= free_km => price (per trip); selebihnya price + (qty - free_km) x extra_price
        Schema::create('service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->enum('calc_type', ['per_unit', 'trip_km'])->default('per_unit');
            $table->unsignedInteger('price');
            $table->string('unit', 20)->default('pcs');
            $table->decimal('free_km', 6, 2)->nullable();
            $table->unsignedInteger('extra_price')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_prices');
        Schema::dropIfExists('services');
        Schema::dropIfExists('categories');
    }
};
