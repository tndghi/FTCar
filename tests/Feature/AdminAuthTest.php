<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'password' => Hash::make('Matkhau@12345'),
        ]);
    }

    /** UC-07 | TC-07-01: đăng nhập đúng tài khoản admin */
    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'Matkhau@12345',
        ]);

        $response->assertRedirect(route('admin.cars.index'));
        $this->assertAuthenticatedAs($admin);
    }

    /** UC-07 | TC-07-02: sai mật khẩu */
    public function test_admin_login_fails_with_wrong_password(): void
    {
        $admin = $this->makeUser('admin');

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'sai-mat-khau',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    /** UC-07 | TC-07-03: tài khoản không có quyền admin (MS08) */
    public function test_customer_account_cannot_login_to_admin(): void
    {
        $customer = $this->makeUser('customer');

        $this->post(route('admin.login.store'), [
            'email' => $customer->email,
            'password' => 'Matkhau@12345',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    /** UC-07 | TC-07-04: bỏ trống email và mật khẩu */
    public function test_admin_login_requires_email_and_password(): void
    {
        $this->post(route('admin.login.store'), [])
            ->assertSessionHasErrors();

        $this->assertGuest();
    }

    /** UC-07 | TC-07-05: admin đã đăng nhập mở lại trang login thì vào thẳng danh sách xe */
    public function test_logged_in_admin_is_redirected_away_from_login_page(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.cars.index'));
    }

    /** UC-07 | TC-07-06: customer đã đăng nhập vào khu admin bị chặn 403 */
    public function test_customer_gets_403_on_admin_area(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)
            ->get(route('admin.cars.index'))
            ->assertForbidden();
    }

    /** UC-07 | TC-07-07: đăng xuất */
    public function test_admin_can_logout(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    /** UC-07 | TC-07-08: đăng nhập sai quá 6 lần/phút bị khóa tạm (throttle) */
    public function test_admin_login_is_throttled_after_too_many_attempts(): void
    {
        $admin = $this->makeUser('admin');

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('admin.login.store'), [
                'email' => $admin->email,
                'password' => 'sai-mat-khau',
            ]);
        }

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'sai-mat-khau',
        ])->assertStatus(429);
    }
}