<?php

namespace Tests\Feature;

use App\Models\CarCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    /** UC-08 | TC-08-01: xóa danh mục không có xe thì thành công */
    public function test_admin_can_delete_an_empty_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = CarCategory::create(['name' => 'Sedan', 'slug' => 'sedan']);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category));

        $this->assertDatabaseMissing('car_categories', ['id' => $category->id]);
    }

    /** UC-08 | TC-08-02: thêm danh mục thiếu tên bị báo lỗi */
    public function test_category_name_is_required(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('car_categories', 0);
    }

    /** UC-08 | TC-08-03: khách chưa đăng nhập không thêm được danh mục */
    public function test_guest_cannot_create_category(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'SUV'])
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('car_categories', 0);
    }
}