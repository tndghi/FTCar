<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UC-05: Đặt lịch xem xe (POST /api/bookings)
 */
class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeCar(): Car
    {
        $category = CarCategory::create(['name' => 'SUV', 'slug' => 'suv']);

        return Car::create([
            'car_category_id' => $category->id,
            'name' => 'Demo SUV',
            'slug' => 'demo-suv',
            'brand' => 'Demo',
            'price' => 100000000,
            'status' => 'published',
            'stock' => 1,
        ]);
    }

    private function validPayload(Car $car, array $override = []): array
    {
        return array_merge([
            'car_id' => $car->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'full_name' => 'Nguyen Van A',
            'phone' => '0900000000',
            'note' => 'Xem xe buổi sáng.',
        ], $override);
    }

    /** TC-05-01: khách vãng lai đặt lịch thành công, trạng thái "chờ duyệt" (MS06) */
    public function test_guest_booking_is_created_with_pending_status(): void
    {
        $car = $this->makeCar();

        $this->postJson('/api/bookings', $this->validPayload($car))
            ->assertCreated()
            ->assertJsonStructure(['message', 'booking']);

        $this->assertDatabaseHas('bookings', [
            'car_id' => $car->id,
            'user_id' => null,
            'full_name' => 'Nguyen Van A',
            'phone' => '0900000000',
            'status' => 'pending',
        ]);
    }

    /** TC-05-02: người dùng đã đăng nhập đặt lịch thì lưu kèm user_id */
    public function test_logged_in_user_booking_is_linked_to_the_user(): void
    {
        $car = $this->makeCar();
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)
            ->postJson('/api/bookings', $this->validPayload($car))
            ->assertCreated();

        $this->assertDatabaseHas('bookings', [
            'car_id' => $car->id,
            'user_id' => $user->id,
        ]);
    }

    /** TC-05-03: gửi form trống thì bị từ chối (422) */
    public function test_booking_requires_data(): void
    {
        $this->postJson('/api/bookings', [])
            ->assertStatus(422);

        $this->assertDatabaseCount('bookings', 0);
    }

    /** TC-05-04: thiếu số điện thoại */
    public function test_booking_requires_a_phone_number(): void
    {
        $car = $this->makeCar();

        $this->postJson('/api/bookings', $this->validPayload($car, ['phone' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');

        $this->assertDatabaseCount('bookings', 0);
    }

    /** TC-05-05: xe không tồn tại */
    public function test_booking_rejects_a_car_that_does_not_exist(): void
    {
        $car = $this->makeCar();

        $this->postJson('/api/bookings', $this->validPayload($car, ['car_id' => 99999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('car_id');

        $this->assertDatabaseCount('bookings', 0);
    }

    /** TC-05-06: ngày giờ hẹn không hợp lệ */
    public function test_booking_rejects_an_invalid_date(): void
    {
        $car = $this->makeCar();

        $this->postJson('/api/bookings', $this->validPayload($car, ['scheduled_at' => 'khong-phai-ngay']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('scheduled_at');

        $this->assertDatabaseCount('bookings', 0);
    }
}