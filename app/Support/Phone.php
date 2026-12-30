<?php

namespace App\Support;

class Phone
{
    /**
     * Приводит номер к единому виду: 8 (701) 123-45-67 и +7 701 123 45 67
     * превращаются в 77011234567, поэтому клиент не задвоится.
     */
    public static function normalize(?string $phone): string
    {
        $digits = self::digits($phone);

        if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
            return '7'.substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            return '7'.$digits;
        }

        return $digits;
    }

    /**
     * Готовит неполный номер для поиска: первая восьмёрка заменяет +7.
     */
    public static function searchDigits(?string $phone): string
    {
        $digits = self::digits($phone);

        if (strlen($digits) > 1 && str_starts_with($digits, '8')) {
            return substr($digits, 1);
        }

        return $digits;
    }

    private static function digits(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone);
    }
}
