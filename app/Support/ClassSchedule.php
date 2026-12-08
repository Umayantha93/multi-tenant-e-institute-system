<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ClassSchedule
{
    /**
     * Count how many times a weekly schedule occurs between two dates, inclusive.
     *
     * @param  list<string>  $days
     */
    public static function sessionsBetween(array $days, CarbonInterface|string $start, CarbonInterface|string $end): int
    {
        $map = [
            'sun' => Carbon::SUNDAY,
            'mon' => Carbon::MONDAY,
            'tue' => Carbon::TUESDAY,
            'wed' => Carbon::WEDNESDAY,
            'thu' => Carbon::THURSDAY,
            'fri' => Carbon::FRIDAY,
            'sat' => Carbon::SATURDAY,
        ];

        $wanted = [];

        foreach ($days as $day) {
            $key = strtolower((string) $day);

            if (array_key_exists($key, $map)) {
                $wanted[] = $map[$key];
            }
        }

        $cursor = Carbon::parse($start)->startOfDay();
        $last = Carbon::parse($end)->startOfDay();
        $count = 0;

        while ($cursor->lte($last)) {
            if (in_array($cursor->dayOfWeek, $wanted, true)) {
                $count++;
            }

            $cursor->addDay();
        }

        return $count;
    }

    /**
     * @param  list<string>  $days
     */
    public static function meetsOn(array $days, CarbonInterface|string $date): bool
    {
        return self::sessionsBetween($days, $date, $date) === 1;
    }
}
