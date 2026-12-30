<?php

namespace App\Support;

class Ean13
{
    /**
     * Магазинный штрихкод: двойка, номер из 11 цифр и контрольная цифра.
     */
    public static function fromNumber(int $number): string
    {
        $digits = '2'.str_pad((string) $number, 11, '0', STR_PAD_LEFT);

        return $digits.self::checkDigit($digits);
    }

    private static function checkDigit(string $digits): int
    {
        $sum = 0;

        foreach (str_split($digits) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }
}
