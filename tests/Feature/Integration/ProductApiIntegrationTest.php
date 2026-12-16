<?php

namespace Tests\Feature\Integration;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithToken(string $phone, string $role): string
    {
        $user = User::forceCreate([
            'name' => ucfirst($role) . ' User',
            'phone' => $phone,
            'password' => Hash::make('secret123'),
            'role' => $role,
        ]);

        return $user->createToken('test-token')->plainTextToken;
    }

    public function test_public_can_list_products(): void
    {
        Product::create(['name' => 'Kopi Arabika', 'description' => 'Kopi pilihan', 'price' => 45000]);
        Product::create(['name' => 'Teh Hijau', 'description' => 'Teh segar', 'price' => 30000]);

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Kopi Arabika'])
            ->assertJsonFragment(['name' => 'Teh Hijau']);
    }

    public function test_public_can_view_single_product(): void
    {
        $product = Product::create(['name' => 'Kopi Robusta', 'description' => 'Kopi kuat', 'price' => 35000]);

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $product->id,
                'name' => 'Kopi Robusta',
                'price' => 35000,
            ]);
    }

    public function test_show_returns_404_when_product_not_found(): void
    {
        $response = $this->getJson('/api/products/99999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Product not found']);
    }

    public function test_admin_can_create_update_and_delete_product(): void
    {
        $token = $this->createUserWithToken('628222222221', 'admin');

        $createResponse = $this->withToken($token)->postJson('/api/admin/products', [
            'name' => 'Coklat Bubuk',
            'description' => 'Coklat murni',
            'price' => 50000,
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonFragment(['name' => 'Coklat Bubuk', 'price' => 50000]);

        $productId = $createResponse->json('id');

        $updateResponse = $this->withToken($token)->putJson("/api/admin/products/{$productId}", [
            'name' => 'Coklat Bubuk Premium',
            'price' => 65000,
        ]);

        $updateResponse->assertStatus(200)
            ->assertJsonFragment(['name' => 'Coklat Bubuk Premium', 'price' => 65000]);

        $deleteResponse = $this->withToken($token)->deleteJson("/api/admin/products/{$productId}");

        $deleteResponse->assertStatus(200)
            ->assertJson(['message' => 'Product deleted successfully']);

        $this->assertDatabaseMissing('products', ['id' => $productId]);
    }

    public function test_non_admin_cannot_create_product(): void
    {
        $token = $this->createUserWithToken('628222222222', 'buyer');

        $response = $this->withToken($token)->postJson('/api/admin/products', [
            'name' => 'Produk Ilegal',
            'price' => 10000,
        ]);

        $response->assertStatus(403);
    }

    public function test_guest_cannot_create_product(): void
    {
        $response = $this->postJson('/api/admin/products', [
            'name' => 'Produk Tanpa Login',
            'price' => 10000,
        ]);

        $response->assertStatus(401);
    }
}
