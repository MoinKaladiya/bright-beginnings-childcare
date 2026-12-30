<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Group;
use App\Support\AttendanceCalendar;
use App\Support\CsvExport;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'month' => 'nullable|date_format:Y-m|before_or_equal:'.today()->format('Y-m'),
            'group_id' => 'nullable|exists:groups,id',
            'child_id' => 'nullable|exists:children,id',
            'format' => 'nullable|in:csv',
        ]);
        $month = $request->input('month') ?: today()->format('Y-m');
        $startDate = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth()->min(today());
        $workingDates = AttendanceCalendar::workingDates($startDate->toDateString(), $endDate->toDateString());
        $query = Child::with(['group', 'attendances' => function ($query) use ($startDate, $endDate) {
            $query->whereBetween('attendanceDate', [$startDate->toDateString(), $endDate->toDateString()]);
        }])->whereDate('enrolmentDate', '<=', $endDate)->where(function ($query) use ($startDate) {
            $query->whereNull('lastAttendanceDate')->orWhereDate('lastAttendanceDate', '>=', $startDate);
        })->orderBy('name');

        if ($request->filled('group_id')) {
            $query->where('group_id', $request->input('group_id'));
        }
        if ($request->filled('child_id')) {
            $query->where('id', $request->input('child_id'));
        }

        $rows = [];
        foreach ($query->get() as $child) {
            $eligibleDates = array_filter($workingDates, function ($date) use ($child) {
                return $date >= $child->enrolmentDate->toDateString()
                    && (!$child->lastAttendanceDate || $date <= $child->lastAttendanceDate->toDateString());
            });
            $records = $child->attendances->filter(fn ($record) => in_array($record->attendanceDate->toDateString(), $eligibleDates));
            $present = $records->where('status', 'Present')->count();
            $absent = $records->where('status', 'Absent')->count();
            $rows[] = ['child' => $child, 'workingDays' => count($eligibleDates), 'present' => $present,
                'absent' => $absent, 'recorded' => $present + $absent, 'unmarked' => count($eligibleDates) - $present - $absent];
        }

        if ($request->input('format') === 'csv') {
            $csvRows = array_map(fn ($row) => [$row['child']->name, $row['child']->group->name, $month,
                $row['workingDays'], $row['present'], $row['absent'], $row['recorded'], $row['unmarked']], $rows);
            return CsvExport::download('attendance-'.$month.'.csv', ['Child', 'Current group', 'Month', 'Eligible working days', 'Present', 'Absent', 'Recorded', 'Unmarked'], $csvRows);
        }

        $groups = Group::orderBy('name')->get();
        $children = Child::orderBy('name')->get();
        return view('reports.index', compact('rows', 'groups', 'children', 'month', 'endDate'));
    }
}
