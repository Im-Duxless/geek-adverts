<?php

namespace App\Enums;

enum ServiceType: string
{
    case Highlight = 'highlight';
    case Badge = 'badge';
    case Vip = 'vip';

    public function label(): string
    {
        return match ($this) {
            self::Highlight => 'Выделение',
            self::Badge => 'Редкость',
            self::Vip => 'VIP-размещение',
        };
    }
}
