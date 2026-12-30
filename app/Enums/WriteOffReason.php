<?php

namespace App\Enums;

enum WriteOffReason: string
{
    case Defect = 'defect';
    case Loss = 'loss';
    case OwnUse = 'own_use';
    case Other = 'other';
}
