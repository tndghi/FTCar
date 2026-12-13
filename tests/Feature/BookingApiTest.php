<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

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
            'status' => 'published',
            'stock' => 1,
        ]);
    }
}
