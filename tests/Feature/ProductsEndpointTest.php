<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductsEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_endpoint_returns_products_from_database(): void
    {
        Product::create([
            'name' => 'Keyboard',
            'sku' => 'KB-TEST-001',
            'description' => 'Test keyboard',
            'price' => 4500.00,
            'stock' => 11,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Mouse',
            'sku' => 'MS-TEST-001',
            'description' => 'Test mouse',
            'price' => 1200.00,
            'stock' => 20,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/products');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Keyboard')
            ->assertJsonPath('data.1.name', 'Mouse');
    }

    public function test_products_endpoint_returns_empty_list_when_no_products_exist(): void
    {
        $response = $this->getJson('/api/v1/products');

        $response
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_product_can_be_created(): void
    {
        $this->authenticateAsAdmin();
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Webcam',
            'sku' => 'WC-TEST-001',
            'description' => 'USB webcam',
            'price' => 2599.99,
            'stock' => 7,
            'is_active' => true,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Webcam')
            ->assertJsonPath('data.sku', 'WC-TEST-001');

        $this->assertDatabaseHas('products', [
            'sku' => 'WC-TEST-001',
            'stock' => 7,
        ]);
    }

    public function test_product_creation_rejects_invalid_price(): void
    {
        $this->authenticateAsAdmin();
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Invalid Webcam',
            'sku' => 'WC-BAD-001',
            'price' => -500,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price');

        $this->assertDatabaseMissing('products', [
            'sku' => 'WC-BAD-001',
        ]);
    }

    public function test_product_creation_rejects_duplicate_sku(): void
    {
        $this->authenticateAsAdmin();
        Product::create([
            'name' => 'Existing product',
            'sku' => 'DUPLICATE-001',
            'price' => 100.00,
            'stock' => 5,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/products', [
            'name' => 'Another product',
            'sku' => 'DUPLICATE-001',
            'price' => 200.00,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sku');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_product_creation_rejects_price_with_more_than_two_decimal_places(): void
    {
        $this->authenticateAsAdmin();
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Precise Webcam',
            'sku' => 'WC-PRECISION-001',
            'price' => 2599.999,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price');

        $this->assertDatabaseMissing('products', [
            'sku' => 'WC-PRECISION-001',
        ]);
    }

    public function test_product_endpoint_returns_single_product(): void
    {
        $product = Product::create([
            'name' => 'Monitor',
            'sku' => 'MN-TEST-001',
            'description' => 'Test monitor',
            'price' => 12000.00,
            'stock' => 5,
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.name', 'Monitor')
            ->assertJsonPath('data.sku', 'MN-TEST-001');
    }

    public function test_product_endpoint_returns_404_when_product_does_not_exist(): void
    {
        $response = $this->getJson('/api/v1/products/999999');

        $response->assertNotFound();
    }

    public function test_product_can_be_partially_updated(): void
    {
        $this->authenticateAsAdmin();
        $product = Product::create([
            'name' => 'Keyboard',
            'sku' => 'KB-PATCH-001',
            'price' => 4500.00,
            'stock' => 11,
            'is_active' => true,
        ]);

        $response = $this->patchJson(
            "/api/v1/products/{$product->id}",
            ['stock' => 10]
        );

        $response
            ->assertOk()
            ->assertJsonPath('data.stock', 10)
            ->assertJsonPath('data.name', 'Keyboard');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 10,
            'name' => 'Keyboard',
        ]);
    }

    public function test_product_can_keep_its_own_sku_when_updated(): void
    {
        $this->authenticateAsAdmin();
        $product = Product::create([
            'name' => 'Mouse',
            'sku' => 'MS-PATCH-001',
            'price' => 1200.00,
            'stock' => 20,
            'is_active' => true,
        ]);

        $response = $this->patchJson(
            "/api/v1/products/{$product->id}",
            [
                'sku' => 'MS-PATCH-001',
                'stock' => 19,
            ]
        );

        $response
            ->assertOk()
            ->assertJsonPath('data.sku', 'MS-PATCH-001')
            ->assertJsonPath('data.stock', 19);
    }

    public function test_product_update_rejects_duplicate_sku(): void
    {
        $this->authenticateAsAdmin();
        Product::create([
            'name' => 'Keyboard',
            'sku' => 'KB-EXISTING-001',
            'price' => 4500.00,
            'stock' => 11,
            'is_active' => true,
        ]);

        $target = Product::create([
            'name' => 'Mouse',
            'sku' => 'MS-TARGET-001',
            'price' => 1200.00,
            'stock' => 20,
            'is_active' => true,
        ]);

        $response = $this->patchJson(
            "/api/v1/products/{$target->id}",
            ['sku' => 'KB-EXISTING-001']
        );

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sku');

        $this->assertDatabaseHas('products', [
            'id' => $target->id,
            'sku' => 'MS-TARGET-001',
        ]);
    }

    public function test_product_update_rejects_invalid_price(): void
    {
        $this->authenticateAsAdmin();
        $product = Product::create([
            'name' => 'Keyboard',
            'sku' => 'KB-PRICE-001',
            'price' => 4500.00,
            'stock' => 11,
            'is_active' => true,
        ]);

        $response = $this->patchJson(
            "/api/v1/products/{$product->id}",
            ['price' => -10]
        );

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'sku' => 'KB-PRICE-001',
        ]);
    }

    public function test_product_can_be_deleted(): void
    {
        $this->authenticateAsAdmin();
        $product = Product::create([
            'name' => 'Disposable product',
            'sku' => 'DELETE-TEST-001',
            'price' => 100.00,
            'stock' => 1,
            'is_active' => true,
        ]);

        $response = $this->deleteJson(
            "/api/v1/products/{$product->id}"
        );

        $response->assertNoContent();

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }

    public function test_deleting_nonexistent_product_returns_404(): void
    {
        $this->authenticateAsAdmin();
        $response = $this->deleteJson('/api/v1/products/999999');

        $response->assertNotFound();
    }

    public function test_product_resource_returns_only_public_fields(): void
    {
        $product = Product::create([
            'name' => 'Monitor',
            'sku' => 'MON-RESOURCE-001',
            'description' => 'Test monitor',
            'price' => 12000.00,
            'stock' => 5,
            'is_active' => true,

        ]);

        $response = $this->getJson(
            "/api/v1/products/{$product->id}"
        );

        $response->assertOk();

        $data = $response->json('data');

        $this->assertSame([
            'id',
            'name',
            'sku',
            'description',
            'price',
            'stock',
            'is_active',
            'category',
            'created_at',
            'updated_at',
        ], array_keys($data));

        $this->assertIsInt($data['stock']);
        $this->assertIsBool($data['is_active']);
        $this->assertNull($data['category']);
    }

    public function test_product_can_be_created_with_existing_category(): void
    {
        $this->authenticateAsAdmin();
        $category = Category::create([
            'name' => 'Keyboards',
        ]);

        $response = $this->postJson('/api/v1/products', [
            'name' => 'Mechanical Keyboard',
            'sku' => 'KB-CATEGORY-001',
            'price' => 7000,
            'stock' => 5,
            'category_id' => $category->id,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('products', [
            'sku' => 'KB-CATEGORY-001',
            'category_id' => $category->id,
        ]);
    }

    public function test_product_creation_rejects_nonexistent_category(): void
    {
        $this->authenticateAsAdmin();
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Mechanical Keyboard',
            'sku' => 'KB-CATEGORY-002',
            'price' => 7000,
            'category_id' => 999999,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->assertDatabaseMissing('products', [
            'sku' => 'KB-CATEGORY-002',
        ]);
    }

    public function test_product_can_be_created_without_category(): void
    {
        $this->authenticateAsAdmin();
        $response = $this->postJson('/api/v1/products', [
            'name' => 'USB Hub',
            'sku' => 'HUB-CATEGORY-001',
            'price' => 1500,
            'category_id' => null,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('products', [
            'sku' => 'HUB-CATEGORY-001',
            'category_id' => null,
        ]);
    }

    public function test_product_update_rejects_nonexistent_category(): void
    {
        $this->authenticateAsAdmin();
        $category = Category::create([
            'name' => 'Keyboards',
        ]);

        $product = Product::create([
            'name' => 'Keyboard',
            'sku' => 'KB-CATEGORY-003',
            'price' => 4500,
            'category_id' => $category->id,
        ]);

        $response = $this->patchJson(
            "/api/v1/products/{$product->id}",
            ['category_id' => 999999]
        );

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_product_keeps_category_when_category_id_is_not_provided_during_update(): void
    {
        $this->authenticateAsAdmin();
        $category = Category::create([
            'name' => 'Keyboards',
        ]);

        $product = Product::create([
            'name' => 'Keyboard',
            'sku' => 'KB-CATEGORY-004',
            'price' => 4500,
            'category_id' => $category->id,
        ]);

        $response = $this->patchJson(
            "/api/v1/products/{$product->id}",
            ['stock' => 10]
        );

        $response->assertOk();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'category_id' => $category->id,
            'stock' => 10,
        ]);
    }

    public function test_product_resource_returns_category_data(): void
    {
        $category = Category::create([
            'name' => 'Keyboards',
        ]);

        $product = Product::create([
            'name' => 'Mechanical Keyboard',
            'sku' => 'KB-RESOURCE-001',
            'price' => 7000,
            'stock' => 5,
            'category_id' => $category->id,
        ]);

        $response = $this->getJson(
            "/api/v1/products/{$product->id}"
        );

        $response
            ->assertOk()
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.category.name', 'Keyboards');
    }

    public function test_products_endpoint_can_filter_by_category(): void
    {
        $keyboards = Category::create([
            'name' => 'Keyboards',
        ]);

        $mice = Category::create([
            'name' => 'Mice',
        ]);

        Product::create([
            'name' => 'Keyboard',
            'sku' => 'KB-FILTER-001',
            'price' => 4500,
            'category_id' => $keyboards->id,
        ]);

        Product::create([
            'name' => 'Mouse',
            'sku' => 'MS-FILTER-001',
            'price' => 1200,
            'category_id' => $mice->id,
        ]);

        $response = $this->getJson(
            '/api/v1/products?category_id='.$keyboards->id
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Keyboard')
            ->assertJsonPath('data.0.category.id', $keyboards->id);
    }

    public function test_products_endpoint_can_filter_by_inactive_status(): void
    {
        Product::create([
            'name' => 'Active keyboard',
            'sku' => 'KB-ACTIVE-001',
            'price' => 4500,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Inactive keyboard',
            'sku' => 'KB-INACTIVE-001',
            'price' => 3500,
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/v1/products?is_active=0');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Inactive keyboard')
            ->assertJsonPath('data.0.is_active', false);
    }

    public function test_products_endpoint_can_search_by_name_and_sku(): void
    {
        Product::create([
            'name' => 'Mechanical Keyboard',
            'sku' => 'KB-SEARCH-001',
            'price' => 4500,
        ]);

        Product::create([
            'name' => 'Gaming Mouse',
            'sku' => 'KB-SEARCH-002',
            'price' => 1200,
        ]);

        Product::create([
            'name' => 'Monitor',
            'sku' => 'MN-SEARCH-001',
            'price' => 12000,
        ]);

        $response = $this->getJson('/api/v1/products?search=KB-SEARCH');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.sku', 'KB-SEARCH-001')
            ->assertJsonPath('data.1.sku', 'KB-SEARCH-002');
    }

    public function test_products_endpoint_can_search_by_name(): void
    {
        Product::create([
            'name' => 'Mechanical Keyboard',
            'sku' => 'KB-NAME-001',
            'price' => 4500,
        ]);

        Product::create([
            'name' => 'Gaming Mouse',
            'sku' => 'MS-NAME-001',
            'price' => 1200,
        ]);

        $response = $this->getJson('/api/v1/products?search=Keyboard');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mechanical Keyboard');
    }

    public function test_products_endpoint_can_sort_by_price_descending(): void
    {
        Product::create([
            'name' => 'Mouse',
            'sku' => 'MS-SORT-001',
            'price' => 1200,
        ]);

        Product::create([
            'name' => 'Keyboard',
            'sku' => 'KB-SORT-001',
            'price' => 4500,
        ]);

        Product::create([
            'name' => 'Monitor',
            'sku' => 'MN-SORT-001',
            'price' => 12000,
        ]);

        $response = $this->getJson(
            '/api/v1/products?sort_by=price&sort_direction=desc'
        );

        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Monitor')
            ->assertJsonPath('data.1.name', 'Keyboard')
            ->assertJsonPath('data.2.name', 'Mouse');
    }

    public function test_products_endpoint_rejects_invalid_sort_field(): void
    {
        $response = $this->getJson('/api/v1/products?sort_by=password');

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort_by');
    }

    public function test_products_endpoint_rejects_invalid_sort_direction(): void
    {
        $response = $this->getJson('/api/v1/products?sort_direction=random');

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort_direction');
    }

    public function test_products_endpoint_can_combine_filters_search_and_sorting(): void
    {
        $keyboards = Category::create(['name' => 'Keyboards']);
        $other = Category::create(['name' => 'Other']);

        Product::create([
            'name' => 'Cheap Keyboard',
            'sku' => 'KB-COMBO-001',
            'price' => 100,
            'category_id' => $keyboards->id,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Expensive Keyboard',
            'sku' => 'KB-COMBO-002',
            'price' => 300,
            'category_id' => $keyboards->id,
            'is_active' => true,
        ]);

        // Подходит по поиску, но не по категории.
        Product::create([
            'name' => 'Other Product',
            'sku' => 'KB-COMBO-003',
            'price' => 999,
            'category_id' => $other->id,
            'is_active' => true,
        ]);

        // Подходит по поиску и категории, но не по is_active.
        Product::create([
            'name' => 'Inactive Keyboard',
            'sku' => 'KB-COMBO-004',
            'price' => 500,
            'category_id' => $keyboards->id,
            'is_active' => false,
        ]);

        $response = $this->getJson(
            '/api/v1/products?'.http_build_query([
                'category_id' => $keyboards->id,
                'is_active' => 1,
                'search' => 'KB-COMBO',
                'sort_by' => 'price',
                'sort_direction' => 'desc',
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Expensive Keyboard')
            ->assertJsonPath('data.1.name', 'Cheap Keyboard');
    }

    public function test_products_endpoint_rejects_nonexistent_category(): void
    {
        $response = $this->getJson('/api/v1/products?category_id=999');

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_products_endpoint_returns_custom_404_response_for_missing_product(): void
    {
        $response = $this->getJson('/api/v1/products/999999');

        $response
            ->assertNotFound()
            ->assertExactJson([
                'message' => 'Resource not found',
            ]);
    }

    public function test_product_creation_rejects_missing_required_fields(): void
    {
        $this->authenticateAsAdmin();
        $response = $this->postJson('/api/v1/products', [
            'name' => '',
            'sku' => '',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'sku']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_unknown_api_route_returns_custom_404_response(): void
    {
        $response = $this->getJson('/api/v1/unknown-endpoint');

        $response
            ->assertNotFound()
            ->assertExactJson([
                'message' => 'Resource not found',
            ]);
    }

    private function authenticateAsAdmin(): void
    {
        $admin = User::factory()->create();

        $admin->role = 'admin';
        $admin->save();

        Sanctum::actingAs($admin);
    }
}
