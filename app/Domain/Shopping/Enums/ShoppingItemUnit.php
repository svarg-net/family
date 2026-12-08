<?php

declare(strict_types=1);

namespace App\Domain\Shopping\Enums;

enum ShoppingItemUnit: string
{
    case PIECE = 'piece';    // шт
    case KILOGRAM = 'kg';    // кг
    case GRAM = 'g';         // г
    case LITER = 'l';        // л
    case MILLILITER = 'ml';  // мл
    case PACKAGE = 'pack';   // уп

    public function label(): string
    {
        return match ($this) {
            self::PIECE => 'шт',
            self::KILOGRAM => 'кг',
            self::GRAM => 'г',
            self::LITER => 'л',
            self::MILLILITER => 'мл',
            self::PACKAGE => 'уп',
        };
    }
}
