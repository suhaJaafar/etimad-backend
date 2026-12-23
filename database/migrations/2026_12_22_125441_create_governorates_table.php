<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Iraq's governorates, from the GeoNames snapshot in database/data/governorates.json. geonames_id and iso_code are the
 * keys maps and other datasets agree on; names are for display, and aliases hold every other spelling people use.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('governorates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('geonames_id')->unique();
            $table->string('iso_code', 5)->unique();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->json('aliases')->default('[]');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('governorates');
    }
};
