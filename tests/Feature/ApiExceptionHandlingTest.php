<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiExceptionHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_500_response_hides_internal_details_when_debug_is_disabled(): void
    {
        config()->set('app.debug', false);

        Route::get('/api/v1/testing-server-error', function () {
            throw new \RuntimeException('Sensitive internal detail');
        });

        $response = $this->getJson('/api/v1/testing-server-error');

        $response
            ->assertStatus(500)
            ->assertExactJson([
                'message' => 'Internal server error',
            ]);
    }

    public function test_api_validation_errors_remain_422_when_debug_is_disabled(): void
    {
        config()->set('app.debug', false);

        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/products', [
            'name' => '',
            'sku' => '',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'sku']);
    }

    public function test_api_404_response_remains_custom_when_debug_is_disabled(): void
    {
        config()->set('app.debug', false);

        $response = $this->getJson('/api/v1/products/999999');

        $response
            ->assertNotFound()
            ->assertExactJson([
                'message' => 'Resource not found',
            ]);
    }
}
