<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class IslamicCalendar
{
    public const TIMEZONE = 'Europe/Istanbul';

    public static function isRamadan(?string $date = null): bool
    {
        $date ??= Carbon::today(self::TIMEZONE)->toDateString();

        foreach (config('site.ramadan') as $period) {
            if ($date >= $period['start'] && $date <= $period['end']) {
                return true;
            }
        }

        return false;
    }

    /** Bitmemiş ilk Ramazan */
    public static function upcomingRamadan(): ?array
    {
        $today = Carbon::today(self::TIMEZONE)->toDateString();

        return collect(config('site.ramadan'))->first(fn (array $period): bool => $period['end'] >= $today);
    }

    public static function holyDays(): array
    {
        $today = Carbon::today(self::TIMEZONE);

        return array_map(function (array $day) use ($today): array {
            $date = Carbon::parse($day['date'], self::TIMEZONE);

            return $day + ['carbon' => $date, 'days_left' => (int) $today->diffInDays($date)];
        }, config('site.holy_days'));
    }

    public static function nextHolyDay(): ?array
    {
        return collect(self::holyDays())->first(fn (array $day): bool => $day['days_left'] >= 0);
    }
}
