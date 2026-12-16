<?php

namespace Tests\Feature\E2E;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChatalogE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_product_and_buyer_completes_checkout_flow(): void
    {
        // 1. Seed admin dan setting awal
        User::forceCreate([
            'name' => 'Admin Chatalog',
            'phone' => '628555555555',
            'password' => Hash::make('admin12345'),
            'role' => 'admin',
        ]);

        Setting::create([
            'key' => 'seller_whatsapp',
            'value' => '628000000000',
        ]);

        // 2. Admin login untuk mendapatkan Bearer token
        $loginResponse = $this->postJson('/api/login', [
            'phone' => '628555555555',
            'password' => 'admin12345',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure(['user', 'token']);

        $token = $loginResponse->json('token');

        // 3. Admin melihat profilnya
        $this->withToken($token)
            ->getJson('/api/admin/user')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Admin Chatalog']);

        // 4. Admin memperbarui nomor WhatsApp penjual
        $this->withToken($token)
            ->putJson('/api/settings', [
                'settings' => [
                    'seller_whatsapp' => '6289999888877',
                ],
            ])
            ->assertStatus(200);

        // 5. Admin membuat produk baru
        $createProductResponse = $this->withToken($token)
            ->postJson('/api/admin/products', [
                'name' => 'Matcha Latte Powder',
                'description' => 'Bubuk matcha Jepang premium',
                'price' => 75000,
            ]);

        $createProductResponse->assertStatus(201);
        $productId = $createProductResponse->json('id');

        // 6. Pembeli melihat daftar dan detail produk
        $this->getJson('/api/products')
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Matcha Latte Powder']);

        $this->getJson("/api/products/{$productId}")
            ->assertStatus(200)
            ->assertJsonFragment(['price' => 75000]);

        // 7. Pembeli melakukan checkout 3 item
        $checkoutResponse = $this->postJson('/api/checkout', [
            'customer_name' => 'Andi Pratama',
            'customer_address' => 'Jl. Asia Afrika No. 10, Bandung',
            'items' => [
                ['id' => $productId, 'quantity' => 3],
            ],
        ]);

        $checkoutResponse->assertStatus(200)
            ->assertJsonStructure(['whatsapp_url']);

        $whatsappUrl = $checkoutResponse->json('whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/6289999888877?text=', $whatsappUrl);

        $decodedMessage = urldecode(explode('?text=', $whatsappUrl)[1]);
        $this->assertStringContainsString('Andi Pratama', $decodedMessage);
        $this->assertStringContainsString('Matcha Latte Powder (x3): Rp225.000', $decodedMessage);
        $this->assertStringContainsString('Total: Rp225.000', $decodedMessage);

        // 8. Admin memperbarui lalu menghapus produk
        $this->withToken($token)
            ->putJson("/api/admin/products/{$productId}", [
                'price' => 80000,
            ])
            ->assertStatus(200)
            ->assertJsonFragment(['price' => 80000]);

        $this->withToken($token)
            ->deleteJson("/api/admin/products/{$productId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('products', ['id' => $productId]);

        // 9. Admin logout
        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJson(['message' => 'Logout berhasil']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
