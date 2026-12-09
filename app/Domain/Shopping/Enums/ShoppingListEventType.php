<?php

declare(strict_types=1);

namespace App\Domain\Shopping\Enums;

enum ShoppingListEventType: string
{
    case ITEM_ADDED = 'item_added';
    case ITEM_UPDATED = 'item_updated';
    case ITEM_DELETED = 'item_deleted';
    case ITEM_TOGGLED = 'item_toggled';
    case LIST_UPDATED = 'list_updated';
    case LIST_COMPLETED = 'list_completed';
    case LIST_REOPENED = 'list_reopened';

    public function label(): string
    {
        return match ($this) {
            self::ITEM_ADDED => 'Товар добавлен',
            self::ITEM_UPDATED => 'Товар изменён',
            self::ITEM_DELETED => 'Товар удалён',
            self::ITEM_TOGGLED => 'Статус товара изменён',
            self::LIST_UPDATED => 'Список обновлён',
            self::LIST_COMPLETED => 'Список завершён',
            self::LIST_REOPENED => 'Список возобновлён',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ITEM_ADDED => 'green',
            self::ITEM_UPDATED => 'blue',
            self::ITEM_DELETED => 'red',
            self::ITEM_TOGGLED => 'yellow',
            self::LIST_UPDATED => 'gray',
            self::LIST_COMPLETED => 'purple',
            self::LIST_REOPENED => 'orange',
        };
    }
}

