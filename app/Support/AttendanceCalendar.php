<?php

namespace App\Support;

use App\Models\Holiday;
use Carbon\Carbon;

class AttendanceCalendar
{
    public static function closureReason($date)
    {
        if (Carbon::parse($date)->isWeekend()) {
            return 'The centre is closed on Saturdays and Sundays.';
        }

        $holiday = Holiday::whereDate('holidayDate', $date)->first();

        return $holiday ? 'The centre is closed for '.$holiday->name.'.' : null;
    }

    public static function workingDates($startDate, $endDate)
    {
        $holidayDates = Holiday::whereBetween('holidayDate', [$startDate, $endDate])
            ->get()->map(fn ($holiday) => $holiday->holidayDate->toDateString())->all();
        $workingDates = [];
        $date = Carbon::parse($startDate);

        while ($date->lte(Carbon::parse($endDate))) {
            if (!$date->isWeekend() && !in_array($date->toDateString(), $holidayDates)) {
                $workingDates[] = $date->toDateString();
            }
            $date->addDay();
        }

        return $workingDates;
    }
}
