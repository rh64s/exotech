<?php

namespace App\Enums;

enum OrderStatus: string
{
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case DENIED = 'denied';
    case ON_CONSIDER = 'consider';

    /** @return list<self> */
    public static function active(): array
    {
        return [self::ON_CONSIDER, self::IN_PROGRESS];
    }

    /** @return list<self> */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::ON_CONSIDER => [self::IN_PROGRESS, self::DENIED],
            self::IN_PROGRESS => [self::COMPLETED],
            default => [],
        };
    }

    public function toString(): string
    {
        return match ($this) {
            self::ON_CONSIDER => 'На рассмотрении',
            self::IN_PROGRESS => 'В работе',
            self::COMPLETED => 'Завершён',
            self::DENIED => 'Отклонён',
        };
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
