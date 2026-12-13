<?php

namespace App\Service;

final class Distribution
{
    public const POSTGRES_ONLY = 'postgres_only';
    public const MONGODB_ONLY = 'mongodb_only';
    public const SHARED = 'shared';

    public static function forRow(int $zeroBasedRow): string
    {
        return match ($zeroBasedRow % 3) {
            0 => self::POSTGRES_ONLY,
            1 => self::MONGODB_ONLY,
            default => self::SHARED,
        };
    }

    public static function includesPostgres(string $group): bool
    {
        return $group === self::POSTGRES_ONLY || $group === self::SHARED;
    }

    public static function includesMongo(string $group): bool
    {
        return $group === self::MONGODB_ONLY || $group === self::SHARED;
    }
}
