<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum RepeatType: string
{
    case Daily = 'daily';
    case Weekday = 'weekday';
    case Weekend = 'weekend';
    case Date = 'date';

    public function label(): string
    {
        return match ($this) {
            self::Daily => '毎日',
            self::Weekday => '平日',
            self::Weekend => '休日',
            self::Date => '日付',
        };
    }

    /** 平日・休日は曜日だけで判定する（祝日は考慮しない） */
    public function matches(CarbonInterface $date, ?CarbonInterface $onDate): bool
    {
        return match ($this) {
            self::Daily => true,
            self::Weekday => $date->isWeekday(),
            self::Weekend => $date->isWeekend(),
            self::Date => $onDate !== null && $date->toDateString() === $onDate->toDateString(),
        };
    }
}
