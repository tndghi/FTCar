<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_only_published_cars(): void
    {
        $category = $this->createCategory();

        $published = $this->createCar($category, [
            'name' => 'Toyota Vios',
            'slug' => 'toyota-vios',
            'brand' => 'Toyota',
            'model' => 'Vios',
            'status' => 'published',
        ]);

        $this->createCar($category, [
            'name' => 'Hidden Draft',
            'slug' => 'hidden-draft',
            'brand' => 'Demo',
            'status' => 'draft',
        ]);

        $this->getJson('/api/cars')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('data.0.category.slug', 'sedan');
    }

    public function test_car_list_supports_search_category_brand_price_and_sort_filters(): void
    {
        $sedan = $this->createCategory('Sedan', 'sedan');
        $suv = $this->createCategory('SUV', 'suv');

        $this->createCar($sedan, [
            'name' => 'Toyota Vios',
            'slug' => 'toyota-vios-filter',
            'brand' => 'Toyota',
            'model' => 'Vios',
            'price' => 500000000,
            'status' => 'published',
        ]);

        $this->createCar($suv, [
            'name' => 'Toyota Fortuner',
            'slug' => 'toyota-fortuner-filter',
            'brand' => 'Toyota',
            'model' => 'Fortuner',
            'price' => 900000000,
            'status' => 'published',
        ]);

        $this->createCar($sedan, [
            'name' => 'Honda Civic',
            'slug' => 'honda-civic-filter',
            'brand' => 'Honda',
            'model' => 'Civic',
            'price' => 700000000,
            'status' => 'published',
        ]);

        $this->getJson('/api/cars?search=Toyota&category=sedan&brand=Toyota&min_price=400000000&max_price=600000000&sort=price_asc')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'toyota-vios-filter');

        $this->getJson('/api/cars?sort=price_desc')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'toyota-fortuner-filter');
    }

    public function test_guest_can_view_a_published_car_by_slug(): void
    {
        $category = $this->createCategory();
        $car = $this->createCar($category, [
            'name' => 'Detailed Car',
            'slug' => 'detailed-car',
            'brand' => 'Demo',
            'status' => 'published',
        ]);

        $this->getJson('/api/cars/'.$car->slug)
            ->assertOk()
            ->assertJsonPath('data.id', $car->id)
            ->assertJsonPath('data.slug', 'detailed-car')
            ->assertJsonPath('data.category.slug', 'sedan')
            ->assertJsonStructure([
                'data' => ['id', 'name', 'slug', 'brand', 'price', 'category', 'parts'],
            ]);
    }

    public function test_unpublished_and_unknown_cars_return_not_found(): void
    {
        $category = $this->createCategory();
        $draft = $this->createCar($category, [
            'name' => 'Draft Car',
            'slug' => 'draft-car',
            'brand' => 'Demo',
            'status' => 'draft',
        ]);

        $this->getJson('/api/cars/'.$draft->slug)->assertNotFound();
        $this->getJson('/api/cars/unknown-car')->assertNotFound();
    }

    private function createCategory(string $name = 'Sedan', string $slug = 'sedan'): CarCategory
    {
        return CarCategory::create([
            'name' => $name,
            'slug' => $slug,
        ]);
    }

    private function createCar(CarCategory $category, array $attributes = []): Car
    {
        return Car::create(array_merge([
            'car_category_id' => $category->id,
            'name' => 'Test Car',
            'slug' => 'test-car',
            'brand' => 'Test',
            'model' => 'Model',
            'year' => 2026,
            'price' => 500000000,
            'status' => 'published',
            'stock' => 1,
        ], $attributes));
    }
}
