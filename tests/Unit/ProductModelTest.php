<?php

namespace Tests\Unit;

use App\Models\Product;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    public function test_image_accessor_returns_null_when_empty(): void
    {
        $product = new Product(['name' => 'Produk A', 'price' => 10000, 'image' => null]);

        $this->assertNull($product->image);
    }

    public function test_image_accessor_returns_external_url_unchanged(): void
    {
        $url = 'https://example.com/images/product.jpg';
        $product = new Product(['name' => 'Produk A', 'price' => 10000, 'image' => $url]);

        $this->assertSame($url, $product->image);
    }

    public function test_image_accessor_formats_dummy_images_path(): void
    {
        $product = new Product(['name' => 'Produk A', 'price' => 10000, 'image' => 'dummy_images/sample.jpg']);

        $this->assertSame(asset('dummy_images/sample.jpg'), $product->image);
    }

    public function test_image_accessor_formats_storage_path(): void
    {
        $product = new Product(['name' => 'Produk A', 'price' => 10000, 'image' => 'products/item.jpg']);

        $this->assertSame(asset('storage/products/item.jpg'), $product->image);
    }
}
