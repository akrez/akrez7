<?php

namespace App\Enums;

enum PayvoiceRangeEnum: string
{
    use Enum;

    case LAST_WEEK = '7d';
    case LAST_MONTH = '30d';
    case LAST_3_MONTHS = '90d';
    case LAST_12_MONTHS = '365d';

    public function days(): int
    {
        return match ($this) {
            self::LAST_WEEK => 7,
            self::LAST_MONTH => 30,
            self::LAST_3_MONTHS => 90,
            self::LAST_12_MONTHS => 365,
        };
    }
}
