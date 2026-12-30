<?php

namespace Tests\Feature;

use App\Enums\UserRole;

class SettingsTest extends ShopTestCase
{
    private const SETTINGS = [
        'shop_name' => 'Gadget KZ',
        'shop_address' => 'Кызылорда, ул. Айтеке би, 10',
        'shop_phone' => '+7 701 123 45 67',
        'receipt_footer' => null,
        'receipt_width' => '58',
    ];

    public function test_settings_have_defaults_and_can_be_changed(): void
    {
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.shop_name', 'Магазин')
            ->assertJsonPath('data.receipt_width', '80');

        $this->putJson('/api/settings', self::SETTINGS)->assertOk();
        $this->getJson('/api/settings')->assertExactJson(['data' => self::SETTINGS]);

        $this->putJson('/api/settings', [...self::SETTINGS, 'receipt_width' => '100'])
            ->assertJsonValidationErrors('receipt_width');
    }

    public function test_seller_reads_settings_but_cannot_change_them(): void
    {
        $this->switchUser($this->createUser('seller', UserRole::Seller));

        $this->getJson('/api/settings')->assertOk();
        $this->putJson('/api/settings', self::SETTINGS)->assertForbidden();
    }
}
