<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Child;
use App\Models\Group;
use App\Models\Holiday;
use App\Support\AttendanceCalendar;

class DashboardController extends Controller
{
    public function index()
    {
        $today = today()->toDateString();
        $closureReason = AttendanceCalendar::closureReason($today);
        $totalChildren = Child::count();
        $activeChildren = Child::where('status', 'Active')->count();
        $eligibleIds = Child::eligibleOn($today)->pluck('id');
        $present = $closureReason ? 0 : Attendance::whereDate('attendanceDate', $today)->whereIn('child_id', $eligibleIds)->where('status', 'Present')->count();
        $absent = $closureReason ? 0 : Attendance::whereDate('attendanceDate', $today)->whereIn('child_id', $eligibleIds)->where('status', 'Absent')->count();
        $unmarked = $closureReason ? 0 : $eligibleIds->count() - $present - $absent;
        $recentChildren = Child::with('group')->orderByDesc('id')->limit(5)->get();
        $groups = Group::withCount('children')->orderBy('name')->get();
        $nextHoliday = Holiday::whereDate('holidayDate', '>=', $today)->orderBy('holidayDate')->first();

        return view('dashboard', compact('totalChildren', 'activeChildren', 'present', 'absent',
            'unmarked', 'closureReason', 'recentChildren', 'groups', 'nextHoliday'));
    }
}
