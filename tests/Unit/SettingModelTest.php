<?php

namespace Tests\Unit;

use App\Models\Setting;
use Tests\TestCase;

class SettingModelTest extends TestCase
{
    public function test_non_image_setting_returns_raw_value(): void
    {
        $setting = new Setting([
            'key' => 'seller_whatsapp',
            'value' => '6281234567890',
        ]);

        $this->assertSame('6281234567890', $setting->value);
    }

    public function test_image_setting_returns_external_url_unchanged(): void
    {
        $url = 'https://example.com/slider1.jpg';
        $setting = new Setting([
            'key' => 'lp_slider_img1',
            'value' => $url,
        ]);

        $this->assertSame($url, $setting->value);
    }

    public function test_image_setting_formats_storage_path(): void
    {
        $setting = new Setting([
            'key' => 'about_image',
            'value' => 'landing-page/about.jpg',
        ]);

        $this->assertSame(asset('storage/landing-page/about.jpg'), $setting->value);
    }
}
