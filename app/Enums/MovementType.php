<?php

namespace App\Enums;

enum MovementType: string
{
    case Sale = 'sale';
    case Receipt = 'receipt';
    case ReceiptItemRemoved = 'receipt_removed';
    case ReceiptItemRestored = 'receipt_restored';
    case WriteOff = 'write_off';
    case WriteOffItemRemoved = 'write_off_removed';
    case WriteOffItemRestored = 'write_off_restored';
    case Initial = 'initial';

    // Раньше остаток правили прямо в карточке товара. Осталось в старой истории.
    case Correction = 'correction';
}
