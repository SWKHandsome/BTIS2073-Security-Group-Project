<?php

namespace App\Support;

use Carbon\CarbonInterface;

class DisplayTime
{
    /**
     * Return the configured display timezone.
     */
    public static function timezone(): string
    {
        return (string) config('app.display_timezone', 'Asia/Kuala_Lumpur');
    }

    /**
     * Format a stored timestamp for display in the configured local timezone.
     */
    public static function format(?CarbonInterface $timestamp): string
    {
        if ($timestamp === null) {
            return '-';
        }

        return $timestamp->copy()->setTimezone(self::timezone())->format('Y-m-d H:i:s P');
    }

    /**
     * Format a stored timestamp as ISO-8601 in the configured local timezone.
     */
    public static function toIso8601(?CarbonInterface $timestamp): ?string
    {
        return $timestamp?->copy()->setTimezone(self::timezone())->toIso8601String();
    }
}
