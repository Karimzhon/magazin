<?php

namespace App\Support;

use DateTimeInterface;

class ShopDate
{
    /**
     * Время магазина без часового пояса: на любом устройстве
     * покажется одинаково.
     */
    public static function format(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d\TH:i:s');
    }
}
