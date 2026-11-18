<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_working_api_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Secret12345',
            'password_confirmation' => 'Secret12345',
        ]);

        $response
            ->assertCreated()
            ->assertJsonStructure([
                'message',
                'user' => [
                    'id',
                    'name',
                    'email',
                ],
                'token',
            ]);

        $userId = $response->json('user.id');
        $token = $response->json('token');

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'email' => 'test@example.com',
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $userId);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Another User',
            'email' => 'existing@example.com',
            'password' => 'Secret12345',
            'password_confirmation' => 'Secret12345',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_can_login_and_receive_api_token(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'Secret12345',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'Secret12345',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email'],
                'token',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($response->json('token'))
            ->getJson('/api/user')
            ->assertOk();
    }

    public function test_login_rejects_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'Secret12345',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'WrongPassword',
        ]);

        $response
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Invalid credentials',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_rejects_nonexistent_email(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'unknown@example.com',
            'password' => 'Secret12345',
        ]);

        $response
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Invalid credentials',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_can_logout_and_only_current_token_is_revoked(): void
    {
        $user = User::factory()->create();

        $firstToken = $user->createToken('first-device')->plainTextToken;
        $secondToken = $user->createToken('second-device')->plainTextToken;

        $response = $this->withToken($firstToken)
            ->postJson('/api/v1/auth/logout');

        $response
            ->assertOk()
            ->assertExactJson([
                'message' => 'Logged out successfully',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        Auth::forgetGuards();

        $this->withToken($firstToken)
            ->getJson('/api/user')
            ->assertUnauthorized();

        Auth::forgetGuards();

        $this->withToken($secondToken)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_guest_cannot_logout(): void
    {
        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertUnauthorized();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $email = 'rate-limit-'.Str::uuid().'@example.com';

        $credentials = [
            'email' => $email,
            'password' => 'WrongPassword123',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', $credentials)
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', $credentials)
            ->assertTooManyRequests();
    }

    public function test_login_validation_errors_do_not_consume_rate_limit(): void
    {
        $email = 'validation-'.Str::uuid().'@example.com';

        User::factory()->create([
            'email' => $email,
        ]);

        // Пять запросов с отсутствующим паролем.
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $email,
            ])->assertUnprocessable();
        }

        // Пять неправильных паролей всё ещё должны пройти.
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $email,
                'password' => 'WrongPassword123',
            ])->assertUnauthorized();
        }

        // Шестая неудачная попытка блокируется.
        $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'WrongPassword123',
        ])->assertTooManyRequests();
    }

    public function test_login_is_rate_limited_by_ip_across_different_emails(): void
    {
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $email = 'ip-limit-'.Str::uuid().'@example.com';

            $this->postJson('/api/v1/auth/login', [
                'email' => $email,
                'password' => 'WrongPassword123',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'another-'.Str::uuid().'@example.com',
            'password' => 'WrongPassword123',
        ])->assertTooManyRequests();
    }

    public function test_successful_logins_do_not_consume_rate_limit(): void
    {
        $email = 'success-'.Str::uuid().'@example.com';

        User::factory()->create([
            'email' => $email,
            'password' => 'Secret12345',
        ]);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $email,
                'password' => 'Secret12345',
            ])->assertOk();
        }
    }
}
