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
            ->assertJsonPath('name', 'Webcam')
            ->assertJsonPath('sku', 'WC-TEST-001');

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
}
