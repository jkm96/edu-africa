<?php

namespace App\Utils\Enums;

/**
 * Roles in the admin panel.
 */
enum AdminRole: string
{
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
            self::MODERATOR => ['submit', 'import', 'write', 'review'],
            self::ADMIN => ['submit', 'import', 'write', 'review', 'delete', 'manage-users'],
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
