<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HolidayController extends Controller
{
    public function index()
    {
        $holidays = Holiday::orderByDesc('holidayDate')->paginate(12);
        return view('holidays.index', compact('holidays'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'holidayDate' => 'required|date_format:Y-m-d|unique:holidays,holidayDate',
        ]);

        if (Carbon::parse($data['holidayDate'])->isWeekend()) {
            throw ValidationException::withMessages(['holidayDate' => 'Weekends are already closed. Choose a weekday.']);
        }
        if (Attendance::whereDate('attendanceDate', $data['holidayDate'])->exists()) {
            throw ValidationException::withMessages(['holidayDate' => 'Attendance already exists on this date. It cannot be made a holiday.']);
        }

        Holiday::create($data);
        return redirect()->route('holidays.index')->with('success', 'Holiday added successfully.');
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();
        return redirect()->route('holidays.index')->with('success', 'Holiday removed. This date is now a working day.');
    }
}
