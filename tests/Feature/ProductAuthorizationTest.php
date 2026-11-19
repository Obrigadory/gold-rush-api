<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_product(): void
    {
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Keyboard',
            'sku' => 'KB-AUTH-001',
            'price' => 100,
        ]);

        $response->assertUnauthorized();
    }

    public function test_regular_user_cannot_create_product(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/v1/products', [
            'name' => 'Keyboard',
            'sku' => 'KB-AUTH-002',
            'price' => 100,
        ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('products', [
            'sku' => 'KB-AUTH-002',
        ]);
    }

    public function test_admin_can_create_product(): void
    {
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/products', [
            'name' => 'Keyboard',
            'sku' => 'KB-AUTH-003',
            'price' => 100,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.sku', 'KB-AUTH-003');
    }

    public function test_regular_user_cannot_update_product(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $product = Product::create([
            'name' => 'Keyboard',
            'sku' => 'AUTH-UPD-001',
            'price' => 100,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->patchJson("/api/v1/products/{$product->id}", [
            'name' => 'Hacked Keyboard',
        ])->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Keyboard',
        ]);
    }

    public function test_regular_user_cannot_delete_product(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $product = Product::create([
            'name' => 'Mouse',
            'sku' => 'AUTH-DEL-001',
            'price' => 100,
            'stock' => 5,
        ]);

        $this->deleteJson("/api/v1/products/{$product->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
        ]);
    }
}
