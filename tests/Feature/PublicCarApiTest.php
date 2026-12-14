<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UC-03: Xem danh sách xe, tìm kiếm và lọc (GET /api/cars)
 */
class PublicCarApiTest extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function makeCar(array $attrs = [], ?CarCategory $category = null): Car
    {
        $this->counter++;
        $category ??= CarCategory::firstOrCreate(['slug' => 'sedan'], ['name' => 'Sedan']);

        return Car::create(array_merge([
            'car_category_id' => $category->id,
            'name' => 'Xe test ' . $this->counter,
            'slug' => 'xe-test-' . $this->counter,
            'brand' => 'Toyota',
            'price' => 500000000,
            'status' => 'published',
            'stock' => 1,
        ], $attrs));
    }

    /** TC-03-01: chỉ hiển thị xe đã xuất bản (published) */
    public function test_car_list_only_returns_published_cars(): void
    {
        $this->makeCar();
        $this->makeCar();
        $this->makeCar(['status' => 'draft']);

        $this->getJson('/api/cars')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    /** TC-03-02: xe đã xóa mềm không hiển thị cho khách */
    public function test_soft_deleted_car_is_hidden_from_the_list(): void
    {
        $car = $this->makeCar();
        $car->delete();

        $this->getJson('/api/cars')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /** TC-03-03: tìm kiếm theo từ khóa tên xe */
    public function test_car_list_can_be_searched_by_keyword(): void
    {
        $this->makeCar(['name' => 'Toyota Vios', 'slug' => 'toyota-vios']);
        $this->makeCar(['name' => 'Honda City', 'slug' => 'honda-city', 'brand' => 'Honda']);

        $this->getJson('/api/cars?search=Vios')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    /** TC-03-04: lọc theo hãng xe */
    public function test_car_list_can_be_filtered_by_brand(): void
    {
        $this->makeCar(['brand' => 'Toyota']);
        $this->makeCar(['brand' => 'Honda']);
        $this->makeCar(['brand' => 'Honda']);

        $this->getJson('/api/cars?brand=Honda')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    /** TC-03-05: lọc theo khoảng giá */
    public function test_car_list_can_be_filtered_by_price_range(): void
    {
        $this->makeCar(['price' => 300000000]);
        $this->makeCar(['price' => 600000000]);
        $this->makeCar(['price' => 900000000]);

        $this->getJson('/api/cars?min_price=500000000&max_price=700000000')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    /** TC-03-06: lọc theo danh mục (kiểu dáng xe) */
    public function test_car_list_can_be_filtered_by_category(): void
    {
        $suv = CarCategory::create(['name' => 'SUV', 'slug' => 'suv']);
        $this->makeCar();
        $this->makeCar([], $suv);

        $this->getJson('/api/cars?category=suv')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    /** TC-03-07: không có xe khớp bộ lọc (MS04) */
    public function test_car_list_is_empty_when_nothing_matches_the_filter(): void
    {
        $this->makeCar();

        $this->getJson('/api/cars?search=khong-ton-tai')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /** TC-03-08: sắp xếp giá tăng dần */
    public function test_car_list_can_be_sorted_by_price_ascending(): void
    {
        $this->makeCar(['name' => 'Xe dat', 'slug' => 'xe-dat', 'price' => 900000000]);
        $this->makeCar(['name' => 'Xe re', 'slug' => 'xe-re', 'price' => 300000000]);

        $names = collect($this->getJson('/api/cars?sort=price_asc')->json('data'))
            ->pluck('name')
            ->all();

        $this->assertSame(['Xe re', 'Xe dat'], $names);
    }

    /** TC-03-09: xem một xe theo slug */
    public function test_car_can_be_shown_by_slug(): void
    {
        $car = $this->makeCar(['slug' => 'toyota-vios']);

        $this->getJson('/api/cars/' . $car->slug)->assertOk();
    }

    /** TC-03-10: slug không tồn tại trả về 404 */
    public function test_unknown_car_slug_returns_404(): void
    {
        $this->getJson('/api/cars/khong-ton-tai')->assertNotFound();
    }

    /** TC-03-11: xe nháp (draft) không xem được công khai */
    public function test_draft_car_is_not_visible_to_the_public(): void
    {
        $car = $this->makeCar(['status' => 'draft']);

        $this->getJson('/api/cars/' . $car->slug)->assertNotFound();
    }
}