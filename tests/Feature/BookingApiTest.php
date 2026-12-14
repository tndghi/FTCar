<?php

namespace Tests\Feature;

<<<<<<< HEAD
use App\Models\Booking;
=======
>>>>>>> e5c75e33811a8a9fa1e3bde57d72749b22d05c26
use App\Models\Car;
use App\Models\CarCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
<<<<<<< HEAD
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

=======
use Tests\TestCase;

/**
 * UC-05: Đặt lịch xem xe (POST /api/bookings)
 */
>>>>>>> e5c75e33811a8a9fa1e3bde57d72749b22d05c26
class BookingApiTest extends TestCase
{
    use RefreshDatabase;

<<<<<<< HEAD
    public function test_guest_can_create_a_booking_without_being_authenticated(): void
    {
        $car = $this->createPublishedCar();

        $this->postJson('/api/bookings', [
            'car_id' => $car->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'full_name' => 'Khách Vãng Lai',
            'phone' => '0900000000',
            'note' => 'Muốn xem xe vào buổi chiều.',
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Đặt lịch thành công, chúng tôi sẽ liên hệ xác nhận sớm.')
            ->assertJsonPath('booking.car_id', $car->id)
            ->assertJsonPath('booking.full_name', 'Khách Vãng Lai')
            ->assertJsonPath('booking.status', 'pending')
            ->assertJsonPath('booking.user_id', null);

        $this->assertDatabaseHas('bookings', [
            'car_id' => $car->id,
            'user_id' => null,
            'full_name' => 'Khách Vãng Lai',
            'status' => 'pending',
        ]);
    }

    public function test_authenticated_user_can_create_a_booking_for_their_account(): void
    {
        $user = User::factory()->create();
        $car = $this->createPublishedCar();
        Sanctum::actingAs($user);

        $this->postJson('/api/bookings', [
            'car_id' => $car->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'full_name' => $user->name,
            'phone' => '0911111111',
        ])
            ->assertCreated()
            ->assertJsonPath('booking.user_id', $user->id);

        $this->assertDatabaseHas('bookings', [
            'car_id' => $car->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_booking_creation_validates_required_fields_and_scheduled_time(): void
    {
        $this->postJson('/api/bookings', [
            'car_id' => 999999,
            'scheduled_at' => now()->subDay()->format('Y-m-d H:i:s'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['car_id', 'scheduled_at', 'full_name', 'phone']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_history_requires_authentication(): void
    {
        $this->getJson('/api/bookings')->assertUnauthorized();
    }

    public function test_authenticated_user_only_sees_their_own_booking_history(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $car = $this->createPublishedCar();

        Booking::create([
            'user_id' => $user->id,
            'car_id' => $car->id,
            'scheduled_at' => now()->addDay(),
            'full_name' => $user->name,
            'phone' => '0900000001',
            'status' => 'pending',
        ]);

        Booking::create([
            'user_id' => $otherUser->id,
            'car_id' => $car->id,
            'scheduled_at' => now()->addDays(2),
            'full_name' => $otherUser->name,
            'phone' => '0900000002',
            'status' => 'pending',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $user->id)
            ->assertJsonPath('data.0.car.name', $car->name);
    }

    public function test_authenticated_user_can_read_their_current_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'API User',
            'email' => 'api-user@example.com',
            'role' => 'customer',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', 'api-user@example.com');
    }

    public function test_current_profile_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    private function createPublishedCar(): Car
    {
        $category = CarCategory::create([
            'name' => 'Sedan',
            'slug' => 'sedan',
        ]);

        return Car::create([
            'car_category_id' => $category->id,
            'name' => 'Test Sedan',
            'slug' => 'test-sedan',
            'brand' => 'Demo',
            'model' => 'S1',
            'year' => 2026,
            'price' => 500000000,
=======
    private function makeCar(): Car
    {
        $category = CarCategory::create(['name' => 'SUV', 'slug' => 'suv']);

        return Car::create([
            'car_category_id' => $category->id,
            'name' => 'Demo SUV',
            'slug' => 'demo-suv',
            'brand' => 'Demo',
            'price' => 100000000,
>>>>>>> e5c75e33811a8a9fa1e3bde57d72749b22d05c26
            'status' => 'published',
            'stock' => 1,
        ]);
    }
<<<<<<< HEAD
}
=======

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
>>>>>>> e5c75e33811a8a9fa1e3bde57d72749b22d05c26
