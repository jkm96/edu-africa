<?php

namespace App\Utils;

use BackedEnum;
use Illuminate\Support\Facades\Lang;

/**
 * Turns field names and stored values into text for the panels.
 */
class Labels
{
    public static function field(string $field): string
    {
        $key = "panel.field.{$field}";

        return Lang::has($key) && is_string(__($key)) ? __($key) : $field;
    }

    public static function value(string $field, mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if ($value === null || $value === '') {
            return '–';
        }

        if (! is_scalar($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if ($field === 'location.country') {
            return Countries::name((string) $value) ?? (string) $value;
        }

        $key = "panel.{$field}.{$value}";

        return in_array($field, ['type', 'ownership_type', 'accreditation_status', 'level', 'mode'], true) && Lang::has($key)
            ? __($key)
            : (string) $value;
    }

    /**
     * Options for a select.
     *
     * @param  class-string<BackedEnum>  $enum
     * @return array<string, string>
     */
    public static function options(string $group, string $enum): array
    {
        return collect($enum::cases())->mapWithKeys(fn ($case) => [$case->value => __("panel.{$group}.{$case->value}")])->all();
    }
}
