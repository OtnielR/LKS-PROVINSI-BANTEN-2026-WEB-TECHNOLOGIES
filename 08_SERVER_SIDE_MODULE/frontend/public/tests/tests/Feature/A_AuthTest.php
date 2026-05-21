<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class A_AuthTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function createUser(array $overrides = []): array
    {
        $data = array_merge([
            'name'       => 'Test User',
            'email'      => 'test@example.com',
            'password'   => Hash::make('password123'),
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        $id = DB::table('users')->insertGetId($data);

        return array_merge(['id' => $id], $data);
    }

    private function loginAndGetToken(string $email = 'test@example.com', string $password = 'password123'): string
    {
        $response = $this->postJson('/api/login', [
            'email'    => $email,
            'password' => $password,
        ]);

        return $response->json('data.token');
    }

    // =========================================================================
    // A1: Register
    // =========================================================================

    /** @test */
    public function test_a1a_register_returns_201_and_stores_user_in_database(): void
    {
        $payload = [
            'name'     => 'Budi Santoso',
            'email'    => 'budi@example.com',
            'password' => 'secret123',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'status', 'message',
                     'data' => ['id', 'name', 'email', 'created_at', 'updated_at', 'token'],
                 ])
                 ->assertJson([
                     'status'  => 'success',
                     'message' => 'Registration successful',
                 ]);

        // Response body must reflect actual DB row — not static
        $userId = $response->json('data.id');
        $dbUser = DB::table('users')->where('id', $userId)->first();

        $this->assertNotNull($dbUser);
        $this->assertSame('Budi Santoso', $dbUser->name);
        $this->assertSame('budi@example.com', $dbUser->email);
        $this->assertSame($response->json('data.name'), $dbUser->name);
        $this->assertSame($response->json('data.email'), $dbUser->email);

        // Token must exist in personal_access_tokens
        $tokenExists = DB::table('personal_access_tokens')
            ->where('tokenable_id', $userId)
            ->exists();
        $this->assertTrue($tokenExists);
    }

    /** @test */
    public function test_a1a_register_returns_422_when_name_is_missing(): void
    {
        $response = $this->postJson('/api/register', [
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJson(['status' => 'error', 'message' => 'Invalid field'])
                 ->assertJsonStructure(['errors']);
    }

    /** @test */
    public function test_a1b_register_returns_422_when_email_is_invalid(): void
    {
        $response = $this->postJson('/api/register', [
            'name'     => 'User',
            'email'    => 'not-an-email',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJson(['status' => 'error', 'message' => 'Invalid field']);
    }

    /** @test */
    public function test_a1b_register_returns_422_when_email_already_exists(): void
    {
        $this->createUser(['email' => 'duplicate@example.com']);

        $response = $this->postJson('/api/register', [
            'name'     => 'Another User',
            'email'    => 'duplicate@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJson(['status' => 'error', 'message' => 'Invalid field']);
    }

    /** @test */
    public function test_a1b_register_returns_422_when_password_is_too_short(): void
    {
        $response = $this->postJson('/api/register', [
            'name'     => 'User',
            'email'    => 'short@example.com',
            'password' => '123',
        ]);

        $response->assertStatus(422)
                 ->assertJson(['status' => 'error', 'message' => 'Invalid field']);
    }

    // =========================================================================
    // A2: Login
    // =========================================================================

    /** @test */
    public function test_a2a_login_returns_200_and_token_matching_database(): void
    {
        $this->createUser([
            'email'    => 'login@example.com',
            'password' => Hash::make('mypassword'),
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'login@example.com',
            'password' => 'mypassword',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status', 'message',
                     'data' => ['id', 'name', 'email', 'created_at', 'updated_at', 'token'],
                 ])
                 ->assertJson([
                     'status'  => 'success',
                     'message' => 'Login successful',
                 ]);

        // Validate that the returned user data matches the actual DB record
        $userId = $response->json('data.id');
        $dbUser = DB::table('users')->where('id', $userId)->first();

        $this->assertNotNull($dbUser);
        $this->assertSame($response->json('data.email'), $dbUser->email);
        $this->assertSame($response->json('data.name'), $dbUser->name);

        // Token must be persisted in personal_access_tokens
        $tokenExists = DB::table('personal_access_tokens')
            ->where('tokenable_id', $userId)
            ->exists();
        $this->assertTrue($tokenExists);
    }

    /** @test */
    public function test_a2b_login_returns_401_when_password_is_wrong(): void
    {
        $this->createUser(['email' => 'user@example.com']);

        $response = $this->postJson('/api/login', [
            'email'    => 'user@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
                 ->assertJson([
                     'status'  => 'error',
                     'message' => 'Username or password incorrect',
                 ]);
    }

    /** @test */
    public function test_a2b_login_returns_401_when_email_does_not_exist(): void
    {
        $response = $this->postJson('/api/login', [
            'email'    => 'nobody@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(401)
                 ->assertJson([
                     'status'  => 'error',
                     'message' => 'Username or password incorrect',
                 ]);
    }

    // =========================================================================
    // A3: Logout
    // =========================================================================

    /** @test */
    public function test_a3a_logout_returns_200_and_deletes_token_from_database(): void
    {
        $this->createUser();
        $token = $this->loginAndGetToken();

        // Token must exist before logout
        $rawToken  = last(explode('|', $token));
        $tokenHash = hash('sha256', $rawToken);

        $response = $this->withHeaders(['Authorization' => "Bearer {$token}"])
                         ->postJson('/api/logout');

        $response->assertStatus(200)
                 ->assertJson([
                     'status'  => 'success',
                     'message' => 'Logout successful',
                 ]);

        // Token must be removed from personal_access_tokens after logout
        $tokenExists = DB::table('personal_access_tokens')
            ->where('token', $tokenHash)
            ->exists();
        $this->assertFalse($tokenExists);
    }

    /** @test */
    public function test_a3b_logout_returns_401_when_no_token_provided(): void
    {
        $response = $this->postJson('/api/logout');

        $response->assertStatus(401)
                 ->assertJson(['status' => 'error']);
    }

    /** @test */
    public function test_a3c_logout_only_invalidates_current_device_token(): void
    {
        $this->createUser();

        // Login from two "devices"
        $token1 = $this->loginAndGetToken();
        $token2 = $this->loginAndGetToken();

        // Logout device 1
        $this->withHeaders(['Authorization' => "Bearer {$token1}"])
             ->postJson('/api/logout')
             ->assertStatus(200);

        // Device 2 token should still be valid
        $this->withHeaders(['Authorization' => "Bearer {$token2}"])
             ->getJson('/api/pages')
             ->assertStatus(200);
    }
}
