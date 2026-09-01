<?php

namespace App\Enums;

enum CitizenshipStatus: string
{
    case ByBirth = 'byBirth';
    case ByNaturalization = 'byNaturalization';

    public static function tryFromValue(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $cleaned = trim($value);

        if ($cleaned === '' || strcasecmp($cleaned, 'null') === 0) {
            return null;
        }

        $normalized = strtolower(str_replace([' ', '_', '-'], '', $cleaned));

        return match ($normalized) {
            'bybirth' => self::ByBirth,
            'bynaturalization' => self::ByNaturalization,
            default => null,
        };
    }
}
