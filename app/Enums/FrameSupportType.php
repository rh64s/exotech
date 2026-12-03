<?php

namespace App\Enums;

enum FrameSupportType: string
{
    case Active = 'active';
    case Passive = 'passive';
    case Hybrid = 'hybrid';

    public function toString(): string
    {
        return match ($this) {
            self::Active => 'Активный',
            self::Passive => 'Пассивный',
            self::Hybrid => 'Гибридный',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $type): array => ['value' => $type->value, 'label' => $type->toString()], self::cases());
    }
}
