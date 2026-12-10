<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 4.5 additive: per-package group pricing policy.
     * - included: base price covers the group (or no surcharge configured).
     * - per_guest: extra_guest_price × additional guests.
     * - flat_setup: setup_fee charged once.
     * - quotation: admin quotes later; customer total is an estimate.
     */
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->string('pricing_policy', 20)->default('included')->after('price');
            $table->decimal('extra_guest_price', 10, 2)->nullable()->after('pricing_policy');
            $table->decimal('setup_fee', 10, 2)->nullable()->after('extra_guest_price');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['pricing_policy', 'extra_guest_price', 'setup_fee']);
        });
    }
};
