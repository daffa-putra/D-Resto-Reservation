<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->string('table_number')->unique();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnUpdate()->restrictOnDelete();
            $table->integer('capacity');
            $table->string('shape')->default('square');
            $table->integer('x_pos')->default(0);
            $table->integer('y_pos')->default(0);
            $table->string('orientation')->nullable();
            $table->string('operational_status')->default('available')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index('area_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
