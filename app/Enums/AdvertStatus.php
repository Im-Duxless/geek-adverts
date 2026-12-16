<?php

namespace App\Enums;

enum AdvertStatus: string
{
    case Moderation = 'moderation';
    case Published = 'published';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Moderation => 'На модерации',
            self::Published => 'Опубликовано',
            self::Declined => 'Отклонено',
        };
    }

    public function targets(): array
    {
        return match ($this) {
            self::Moderation => [self::Published, self::Declined],
            self::Published => [self::Declined],
            self::Declined => [],
        };
    }
}
