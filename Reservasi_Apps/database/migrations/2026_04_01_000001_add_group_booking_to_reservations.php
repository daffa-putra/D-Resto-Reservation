<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 4.5 additive: group / custom-seating bookings.
     * Standard bookings keep restaurant_table_id; group requests use
     * preferred_area_id + allocations instead (table stays null).
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('booking_type', 20)->default('standard')->after('reservation_status');
            $table->foreignId('preferred_area_id')->nullable()->after('restaurant_table_id')
                ->constrained('areas')->cascadeOnUpdate()->nullOnDelete();
            $table->string('occasion', 80)->nullable()->after('special_request');
            $table->text('seating_notes')->nullable()->after('occasion');
            $table->string('arrangement_status', 30)->nullable()->after('booking_type');
            $table->text('admin_notes')->nullable()->after('arrangement_status');
            $table->decimal('quoted_total', 10, 2)->nullable()->after('total_amount');
            $table->boolean('is_estimate')->default(false)->after('quoted_total');
        });

        // Group requests have no single table until admin allocates.
        // Raw statement avoids a doctrine/dbal dependency for one nullability change.
        DB::statement('ALTER TABLE reservations ALTER COLUMN restaurant_table_id DROP NOT NULL');
    }

    public function down(): void
    {
        // NOTE: fails if group (table-less) rows still exist — delete them first.
        DB::statement('ALTER TABLE reservations ALTER COLUMN restaurant_table_id SET NOT NULL');
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn([
                'booking_type', 'preferred_area_id', 'occasion', 'seating_notes',
                'arrangement_status', 'admin_notes', 'quoted_total', 'is_estimate',
            ]);
        });
    }
};
