<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UC-11: Quản lý lịch hẹn (Admin)
 */
class AdminBookingTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(): Booking
    {
        $category = CarCategory::create(['name' => 'Sedan', 'slug' => 'sedan']);
        $car = Car::create([
            'car_category_id' => $category->id,
            'name' => 'Demo Sedan',
            'slug' => 'demo-sedan',
            'brand' => 'Demo',
            'price' => 100000000,
            'status' => 'published',
            'stock' => 1,
        ]);

        return Booking::create([
            'user_id' => null,
            'car_id' => $car->id,
            'scheduled_at' => now()->addDay(),
            'full_name' => 'Khach Hang Test',
            'phone' => '0900000000',
            'status' => 'pending',
        ]);
    }

    /** TC-11-01: admin xem được danh sách lịch hẹn */
    public function test_admin_can_view_the_booking_list(): void
    {
        $this->makeBooking();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Khach Hang Test');
    }

    /** TC-11-02: trạng thái không hợp lệ bị từ chối, lịch hẹn giữ nguyên */
    public function test_invalid_booking_status_is_rejected(): void
    {
        $booking = $this->makeBooking();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $booking), ['status' => 'khong-hop-le'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
    }

    /** TC-11-03: tài khoản customer không đổi được trạng thái (403) */
    public function test_customer_cannot_update_a_booking(): void
    {
        $booking = $this->makeBooking();
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->patch(route('admin.bookings.update', $booking), ['status' => 'confirmed'])
            ->assertForbidden();

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
    }

    /** TC-11-04: khách chưa đăng nhập bị chuyển về trang đăng nhập admin */
    public function test_guest_cannot_view_the_booking_list(): void
    {
        $this->get(route('admin.bookings.index'))
            ->assertRedirect(route('admin.login'));
    }

    /** TC-11-05: cập nhật lịch hẹn không tồn tại trả về 404 */
    public function test_updating_a_missing_booking_returns_404(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch('/admin/bookings/99999', ['status' => 'confirmed'])
            ->assertNotFound();
    }
}