<?php

namespace Tests\Feature\Admin;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\Review;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function completedBooking(string $phone): Reservation
    {
        $this->seed();
        $table = RestaurantTable::where('table_number', 'T6')->firstOrFail();
        $reservation = app(ReservationService::class)->create([
            'date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120,
            'guests' => 2, 'package_id' => null, 'items' => [], 'table_id' => $table->id,
            'name' => 'Review Guest', 'phone' => $phone,
            'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
        ], 'adm-rev-'.uniqid());
        $reservation->update(['reservation_status' => 'completed']);

        return $reservation;
    }

    public function test_public_submission_requires_completed_booking_and_phone(): void
    {
        $phone = '+61'.random_int(10000000, 99999999);
        $reservation = $this->completedBooking($phone);

        // Wrong phone rejected.
        $this->post('/reviews', [
            'code' => $reservation->reservation_code, 'phone' => '+60000000000', 'rating' => 5,
        ])->assertSessionHasErrors('code');

        // Rating out of range rejected.
        $this->post('/reviews', [
            'code' => $reservation->reservation_code, 'phone' => $phone, 'rating' => 9,
        ])->assertSessionHasErrors('rating');

        // Valid submission → pending moderation, invisible publicly.
        $this->post('/reviews', [
            'code' => $reservation->reservation_code, 'phone' => $phone, 'rating' => 5, 'comment' => 'Great demo meal',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $review = Review::where('reservation_id', $reservation->id)->firstOrFail();
        $this->assertFalse((bool) $review->is_approved);
        $this->get('/reviews')->assertDontSee('Great demo meal');

        // Duplicate prevented.
        $this->post('/reviews', [
            'code' => $reservation->reservation_code, 'phone' => $phone, 'rating' => 4,
        ])->assertSessionHasErrors('code');
    }

    public function test_pending_booking_cannot_submit_review(): void
    {
        $this->seed();
        $table = RestaurantTable::where('table_number', 'T5')->firstOrFail();
        $phone = '+61'.random_int(10000000, 99999999);
        $reservation = app(ReservationService::class)->create([
            'date' => now('Asia/Kuala_Lumpur')->addDays(9)->format('Y-m-d'), 'start_time' => '19:00', 'duration' => 120,
            'guests' => 2, 'package_id' => null, 'items' => [], 'table_id' => $table->id,
            'name' => 'Pending Guest', 'phone' => $phone,
            'email' => null, 'special_request' => null, 'payment_method' => 'pay_at_restaurant',
        ], 'adm-rev-pending-'.uniqid());

        $this->post('/reviews', [
            'code' => $reservation->reservation_code, 'phone' => $phone, 'rating' => 5,
        ])->assertSessionHasErrors('code');
    }

    public function test_admin_moderation_controls_visibility(): void
    {
        $phone = '+61'.random_int(10000000, 99999999);
        $reservation = $this->completedBooking($phone);
        $this->post('/reviews', [
            'code' => $reservation->reservation_code, 'phone' => $phone, 'rating' => 4, 'comment' => 'Moderate me',
        ]);
        $review = Review::where('reservation_id', $reservation->id)->firstOrFail();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/reviews?approval=pending')->assertOk()->assertSee('Moderate me');

        $this->actingAs($admin)->patch("/admin/reviews/{$review->id}/approve")->assertSessionHasNoErrors();
        $this->assertTrue((bool) $review->fresh()->is_approved);
        $this->get('/reviews')->assertSee('Moderate me');

        $this->actingAs($admin)->patch("/admin/reviews/{$review->id}/hide")->assertSessionHasNoErrors();
        $this->get('/reviews')->assertDontSee('Moderate me');

        $this->actingAs($admin)->delete("/admin/reviews/{$review->id}")->assertSessionHasNoErrors();
        $this->assertNull(Review::find($review->id));
    }

    public function test_review_submission_rate_limited(): void
    {
        $this->seed();
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/reviews', ['code' => 'AAAAAAAA', 'phone' => 'x', 'rating' => 5]);
            if ($i >= 5) {
                $response->assertStatus(429);
            }
        }
    }
}
