<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Child;
use App\Models\Group;
use App\Support\AttendanceCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['date' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'group_id' => 'nullable|exists:groups,id']);
        $attendanceDate = $request->input('date') ?: today()->toDateString();
        $closureReason = AttendanceCalendar::closureReason($attendanceDate);
        $groups = Group::orderBy('name')->get();
        $query = Child::with('group')->eligibleOn($attendanceDate)->orderBy('name');
        if ($request->filled('group_id')) {
            $query->where('group_id', $request->input('group_id'));
        }
        $children = $query->get();
        $records = Attendance::whereDate('attendanceDate', $attendanceDate)->get()->keyBy('child_id');

        return view('attendance.index', compact('attendanceDate', 'closureReason', 'groups', 'children', 'records'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'attendanceDate' => 'required|date_format:Y-m-d|before_or_equal:today',
            'group_id' => 'nullable|exists:groups,id',
            'records' => 'required|array|min:1',
            'records.*.child_id' => 'required|integer|distinct|exists:children,id',
            'records.*.status' => ['nullable', Rule::in(['Present', 'Absent'])],
            'records.*.remarks' => 'nullable|string|max:255',
        ]);
        $closureReason = AttendanceCalendar::closureReason($data['attendanceDate']);
        if ($closureReason) {
            throw ValidationException::withMessages(['attendanceDate' => $closureReason]);
        }

        $eligibleQuery = Child::eligibleOn($data['attendanceDate']);
        if (!empty($data['group_id'])) {
            $eligibleQuery->where('group_id', $data['group_id']);
        }
        $eligibleIds = $eligibleQuery->pluck('id')->all();

        foreach ($data['records'] as $record) {
            if (!in_array($record['child_id'], $eligibleIds)) {
                throw ValidationException::withMessages(['records' => 'A selected child is not eligible on this date or in this group. Reload the attendance list.']);
            }
            if (empty($record['status']) && !empty($record['remarks'])) {
                throw ValidationException::withMessages(['records' => 'Choose Present or Absent before adding remarks.']);
            }
        }

        DB::transaction(function () use ($data, $request) {
            foreach ($data['records'] as $record) {
                $key = ['child_id' => $record['child_id'], 'attendanceDate' => $data['attendanceDate']];
                if (empty($record['status'])) {
                    Attendance::where($key)->delete();
                } else {
                    Attendance::upsert([array_merge($key, [
                        'status' => $record['status'], 'remarks' => $record['remarks'] ?? null,
                        'created_at' => now(), 'updated_at' => now(), 'updatedBy' => $request->user()->id,
                    ])], ['child_id', 'attendanceDate'], ['status', 'remarks', 'updated_at', 'updatedBy']);
                }
            }
        });

        return redirect()->route('attendance.index', ['date' => $data['attendanceDate'], 'group_id' => $data['group_id'] ?? null])
            ->with('success', 'Attendance saved successfully. Unmarked rows have no attendance record.');
    }

    public function history(Request $request)
    {
        $request->validate([
            'child_id' => 'nullable|exists:children,id',
            'fromDate' => 'nullable|date_format:Y-m-d',
            'toDate' => 'nullable|date_format:Y-m-d|after_or_equal:fromDate',
        ]);
        $query = Attendance::with(['child.group', 'updatedByUser'])->orderByDesc('attendanceDate')->orderBy('child_id');
        if ($request->filled('child_id')) {
            $query->where('child_id', $request->input('child_id'));
        }
        if ($request->filled('fromDate')) {
            $query->whereDate('attendanceDate', '>=', $request->input('fromDate'));
        }
        if ($request->filled('toDate')) {
            $query->whereDate('attendanceDate', '<=', $request->input('toDate'));
        }
        $attendances = $query->paginate(15)->withQueryString();
        $children = Child::orderBy('name')->get();
        return view('attendance.history', compact('attendances', 'children'));
    }
}
