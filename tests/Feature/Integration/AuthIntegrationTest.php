<?php

namespace Tests\Feature\Integration;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $phone, string $role = 'admin', string $password = 'secret123'): User
    {
        return User::forceCreate([
            'name' => 'Test User',
            'phone' => $phone,
            'password' => Hash::make($password),
            'role' => $role,
        ]);
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $this->createUser('628111111111', 'admin', 'secret123');

        $response = $this->postJson('/api/login', [
            'phone' => '628111111111',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => ['id', 'name', 'phone', 'role'],
                'token',
            ]);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $this->createUser('628111111112', 'admin', 'secret123');

        $response = $this->postJson('/api/login', [
            'phone' => '628111111112',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Nomor WhatsApp atau password salah']);
    }

    public function test_non_admin_user_cannot_login(): void
    {
        $this->createUser('628111111113', 'buyer', 'secret123');

        $response = $this->postJson('/api/login', [
            'phone' => '628111111113',
            'password' => 'secret123',
        ]);

        $response->assertStatus(403)
            ->assertJson(['message' => 'Anda tidak memiliki akses admin']);
    }

    public function test_admin_can_logout(): void
    {
        $admin = $this->createUser('628111111114', 'admin', 'secret123');
        $token = $admin->createToken('admin-token')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Logout berhasil']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
