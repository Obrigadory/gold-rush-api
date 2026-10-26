<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'created_at',
            'updated_at',
        ], array_keys($data));

        $this->assertIsInt($data['stock']);
        $this->assertIsBool($data['is_active']);
    }
}
