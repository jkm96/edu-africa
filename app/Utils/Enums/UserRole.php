<?php

namespace App\Utils\Enums;

enum UserRole: string
{
    case CONTRIBUTOR = 'contributor';
    case PARTNER = 'partner';
    case MODERATOR = 'moderator';
    case ADMIN = 'admin';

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
            self::MODERATOR => ['submit', 'import', 'write', 'review'],
            self::ADMIN => ['submit', 'import', 'write', 'review', 'delete', 'manage-users'],
        };
    }

    public function isStaff(): bool
    {
        return $this === self::MODERATOR || $this === self::ADMIN;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
