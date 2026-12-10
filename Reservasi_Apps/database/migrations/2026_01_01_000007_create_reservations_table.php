<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_code', 8)->unique();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            $table->integer('guest_count');
            $table->date('reservation_date')->index();
            $table->timestamp('start_at');
            $table->timestamp('end_at');
            $table->foreignId('restaurant_table_id')->constrained('restaurant_tables')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->cascadeOnUpdate()->nullOnDelete();
            $table->text('special_request')->nullable();
            $table->string('reservation_status')->default('pending')->index();
            $table->string('payment_method')->nullable();
            $table->string('payment_status')->default('unpaid')->index();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->json('package_snapshot')->nullable();
            $table->timestamps();

            $table->index(['restaurant_table_id', 'reservation_status']);
            $table->index(['reservation_date', 'restaurant_table_id']);
            $table->index(['start_at', 'end_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
