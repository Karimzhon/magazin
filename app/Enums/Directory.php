<?php

namespace App\Enums;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;

/**
 * Справочники, из которых выбирают значения в карточке товара.
 */
enum Directory: string
{
    case Brands = 'brands';
    case Categories = 'categories';

    public function query(): Builder
    {
        return match ($this) {
            self::Brands => Brand::query(),
            self::Categories => Category::query(),
        };
    }
}
