<?php

namespace App\Enums;

enum UserRole: string
{
    // Всё, включая управление пользователями.
    case SuperAdmin = 'superadmin';

    // Все разделы магазина, кроме пользователей.
    case Admin = 'admin';

    // Только режим продаж.
    case Seller = 'seller';
}
