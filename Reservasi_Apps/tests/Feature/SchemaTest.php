<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_twelve_required_tables_exist(): void
    {
        foreach (['users', 'areas', 'restaurant_tables', 'categories', 'menus', 'packages', 'package_addons', 'reservations', 'reservation_items', 'reviews', 'sessions', 'password_reset_tokens'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_reservations_has_required_columns(): void
    {
        foreach (['reservation_code', 'customer_name', 'customer_phone', 'guest_count', 'reservation_date', 'start_at', 'end_at', 'restaurant_table_id', 'reservation_status', 'payment_status', 'subtotal', 'total_amount'] as $col) {
            $this->assertTrue(Schema::hasColumn('reservations', $col), "Missing column: {$col}");
        }
    }

    public function test_money_columns_use_decimal(): void
    {
        $this->assertEquals('numeric', Schema::getColumnType('menus', 'price'));
        $this->assertEquals('numeric', Schema::getColumnType('reservations', 'total_amount'));
    }
}
