<?php

namespace App\Enums;

enum CharacteristicsType: string
{
    case String = 'string';
    case Integer = 'int';
    case Boolean = 'bool';
    case Float = 'float';

    public function toString(): string
    {
        return match ($this) {
            self::String => 'Строка',
            self::Integer => 'Целое число',
            self::Float => 'Дробное число',
            self::Boolean => 'Логическое',
        };
    }

    public function valueColumn(): string
    {
        return 'value_'.$this->value;
    }

    /** @return list<string> */
    public static function valueColumns(): array
    {
        return array_map(fn (self $type): string => $type->valueColumn(), self::cases());
    }

    /**
     * Get all enum values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
