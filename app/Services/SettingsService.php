<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Настройки магазина: что печатать на чеке и на какой ленте.
 */
class SettingsService
{
    private const DEFAULTS = [
        'shop_name' => 'Магазин',
        'shop_address' => null,
        'shop_phone' => null,
        'receipt_footer' => 'Спасибо за покупку!',
        'receipt_width' => '80',
    ];

    public function all(): array
    {
        $saved = Setting::query()
            ->whereIn('key', array_keys(self::DEFAULTS))
            ->pluck('value', 'key')
            ->all();

        return [...self::DEFAULTS, ...$saved];
    }

    public function save(array $settings): void
    {
        DB::transaction(function () use ($settings) {
            foreach (array_keys(self::DEFAULTS) as $key) {
                Setting::updateOrCreate(['key' => $key], ['value' => $settings[$key] ?? null]);
            }
        });
    }
}
