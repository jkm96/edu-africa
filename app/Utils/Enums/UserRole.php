<?php

namespace App\Utils\Enums;

/**
 * Roles in the submission panel. Staff have an AdminRole.
 */
enum UserRole: string
{
    case CONTRIBUTOR = 'contributor';
    case PARTNER = 'partner';

    /**
     * What each role may do. A token can narrow this list but never widen it.
     *
     * @return list<string>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::CONTRIBUTOR => ['submit'],
            self::PARTNER => ['submit', 'import'],
        };
    }

    /**
     * How many submissions an account may send in an hour, one at a time. CSV imports do not count.
     */
    public function hourlySubmissions(): int
    {
        return match ($this) {
            self::CONTRIBUTOR => 30,
            self::PARTNER => 300,
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
