<?php

namespace App\Enums;

enum Role: string
{
    case User = 'user';
    case Moderator = 'moderator';

    public function label(): string
    {
        return $this === self::Moderator ? 'Модератор' : 'Пользователь';
    }
}
