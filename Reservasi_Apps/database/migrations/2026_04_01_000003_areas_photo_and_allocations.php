<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 4.5 additive: illustrative area photos + confirmed
     * multi-table allocations for group bookings.
     */
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('description');
        });

        Schema::create('reservation_table_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('restaurant_table_id')->constrained('restaurant_tables')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['reservation_id', 'restaurant_table_id'], 'alloc_reservation_table_unique');
            $table->index('restaurant_table_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_table_allocations');
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });
    }
};
