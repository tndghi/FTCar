<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * UC-09: Quản lý xe (thêm, sửa, xóa, upload file 3D .glb)
 */
class AdminCarTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeCategory(): CarCategory
    {
        return CarCategory::create(['name' => 'SUV', 'slug' => 'suv']);
    }

    private function makeCar(CarCategory $category, array $override = []): Car
    {
        return Car::create(array_merge([
            'car_category_id' => $category->id,
            'name' => 'Demo SUV',
            'slug' => 'demo-suv',
            'brand' => 'Demo',
            'price' => 100000000,
            'status' => 'published',
            'stock' => 1,
        ], $override));
    }

    private function carPayload(CarCategory $category, array $override = []): array
    {
        return array_merge([
            'car_category_id' => $category->id,
            'name' => 'Xe moi',
            'slug' => 'xe-moi',
            'brand' => 'Toyota',
            'model' => 'Vios',
            'year' => 2026,
            'price' => 500000000,
            'status' => 'published',
            'stock' => 2,
        ], $override);
    }

    /** TC-09-01: admin xem được danh sách xe */
    public function test_admin_can_view_the_car_list(): void
    {
        $category = $this->makeCategory();
        $this->makeCar($category, ['name' => 'Xe hien thi']);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.cars.index'))
            ->assertOk()
            ->assertSee('Xe hien thi');
    }

    /** TC-09-02: thêm xe thiếu tên thì báo lỗi */
    public function test_car_name_is_required_when_creating(): void
    {
        $category = $this->makeCategory();

        $this->actingAs($this->makeAdmin())
            ->post(route('admin.cars.store'), $this->carPayload($category, ['name' => '']))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('cars', 0);
    }

    /** TC-09-03: file tải lên sai định dạng 3D bị từ chối */
    public function test_non_glb_file_is_rejected_as_3d_model(): void
    {
        Storage::fake('public');
        $category = $this->makeCategory();

        $this->actingAs($this->makeAdmin())
            ->post(route('admin.cars.store'), $this->carPayload($category, [
                'model_3d' => UploadedFile::fake()->create('virus.exe', 100, 'application/octet-stream'),
            ]))
            ->assertSessionHasErrors('model_3d');

        $this->assertDatabaseCount('cars', 0);
    }

    /** TC-09-04: thêm xe không kèm file 3D thì xe chưa có mô hình 3D */
    public function test_car_can_be_created_without_a_3d_model(): void
    {
        $category = $this->makeCategory();

        $this->actingAs($this->makeAdmin())
            ->post(route('admin.cars.store'), $this->carPayload($category))
            ->assertRedirect(route('admin.cars.index'));

        $car = Car::where('slug', 'xe-moi')->firstOrFail();
        $this->assertFalse((bool) $car->has_3d_model);
    }

    /** TC-09-05: khách chưa đăng nhập không thêm được xe */
    public function test_guest_cannot_create_a_car(): void
    {
        $category = $this->makeCategory();

        $this->post(route('admin.cars.store'), $this->carPayload($category))
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('cars', 0);
    }

    /** TC-09-06: tài khoản customer không thêm được xe (403) */
    public function test_customer_cannot_create_a_car(): void
    {
        $category = $this->makeCategory();
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->post(route('admin.cars.store'), $this->carPayload($category))
            ->assertForbidden();

        $this->assertDatabaseCount('cars', 0);
    }

    /** TC-09-07: admin sửa giá xe */
    public function test_admin_can_update_the_car_price(): void
    {
        $category = $this->makeCategory();
        $car = $this->makeCar($category);

        $this->actingAs($this->makeAdmin())
            ->put(route('admin.cars.update', $car), $this->carPayload($category, [
                'name' => $car->name,
                'slug' => $car->slug,
                'brand' => $car->brand,
                'price' => 750000000,
            ]))
            ->assertRedirect(route('admin.cars.index'));

        $this->assertEquals(750000000, (float) $car->fresh()->price);
    }

    /** TC-09-08: xóa xe là xóa mềm (soft delete), dữ liệu vẫn còn trong database */
    public function test_deleting_a_car_is_a_soft_delete(): void
    {
        $category = $this->makeCategory();
        $car = $this->makeCar($category);

        $this->actingAs($this->makeAdmin())
            ->delete(route('admin.cars.destroy', $car));

        $this->assertSoftDeleted('cars', ['id' => $car->id]);
    }
}