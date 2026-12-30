<?php

namespace App\Enums;

enum CashOperationType: string
{
    case Income = 'income';
    case Expense = 'expense';
}
