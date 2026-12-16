<?php

namespace Tests\Feature\Integration;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingAndCheckoutIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_get_settings(): void
    {
        Setting::create(['key' => 'seller_whatsapp', 'value' => '6281234567890']);
        Setting::create(['key' => 'store_name', 'value' => 'Chatalog Store']);

        $response = $this->getJson('/api/settings');

        $response->assertStatus(200)
            ->assertJson([
                'seller_whatsapp' => '6281234567890',
                'store_name' => 'Chatalog Store',
            ]);
    }

    public function test_admin_can_update_settings(): void
    {
        Setting::create(['key' => 'seller_whatsapp', 'value' => '628000000000']);

        $admin = User::forceCreate([
            'name' => 'Admin',
            'phone' => '628333333331',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);
        $token = $admin->createToken('admin-token')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/settings', [
            'settings' => [
                'seller_whatsapp' => '6289876543210',
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Settings updated successfully']);

        $this->assertDatabaseHas('settings', [
            'key' => 'seller_whatsapp',
            'value' => '6289876543210',
        ]);
    }

    public function test_checkout_returns_whatsapp_url_with_correct_total(): void
    {
        Setting::create(['key' => 'seller_whatsapp', 'value' => '6281234567890']);
        $product = Product::create(['name' => 'Kopi Gayo', 'price' => 50000]);

        $response = $this->postJson('/api/checkout', [
            'customer_name' => 'Budi',
            'customer_address' => 'Jl. Merdeka No. 1',
            'items' => [
                ['id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['whatsapp_url']);

        $whatsappUrl = $response->json('whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $whatsappUrl);

        $decodedMessage = urldecode(explode('?text=', $whatsappUrl)[1]);
        $this->assertStringContainsString('Budi', $decodedMessage);
        $this->assertStringContainsString('Kopi Gayo (x2): Rp100.000', $decodedMessage);
        $this->assertStringContainsString('Total: Rp100.000', $decodedMessage);
    }

    public function test_checkout_fails_when_seller_whatsapp_setting_is_missing(): void
    {
        $product = Product::create(['name' => 'Kopi Toraja', 'price' => 40000]);

        $response = $this->postJson('/api/checkout', [
            'customer_name' => 'Siti',
            'customer_address' => 'Jl. Sudirman No. 2',
            'items' => [
                ['id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $response->assertStatus(500)
            ->assertJson(['message' => 'Nomor WhatsApp penjual belum diatur.']);
    }

    public function test_checkout_validates_required_fields(): void
    {
        $response = $this->postJson('/api/checkout', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['customer_name', 'customer_address', 'items']);
    }
}
