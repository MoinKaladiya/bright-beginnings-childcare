<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Group;
use App\Support\CsvExport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChildController extends Controller
{
    public function index(Request $request)
    {
        $children = $this->filteredChildren($request)->paginate(10)->withQueryString();
        $groups = Group::orderBy('name')->get();
        return view('children.index', compact('children', 'groups'));
    }

    public function create()
    {
        return view('children.form', ['child' => new Child, 'groups' => Group::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $child = Child::create($this->validateChild($request));
        return redirect()->route('children.show', $child)->with('success', 'Child enrolled successfully.');
    }

    public function show(Child $child)
    {
        $child->load('group');
        $attendances = $child->attendances()->orderByDesc('attendanceDate')->paginate(10);
        return view('children.show', compact('child', 'attendances'));
    }

    public function edit(Child $child)
    {
        return view('children.form', ['child' => $child, 'groups' => Group::orderBy('name')->get()]);
    }

    public function update(Request $request, Child $child)
    {
        $child->update($this->validateChild($request, $child));
        return redirect()->route('children.show', $child)->with('success', 'Child details updated successfully.');
    }

    public function destroy(Child $child)
    {
        $child->delete();
        return redirect()->route('children.index')->with('success', 'Child and linked attendance records deleted permanently.');
    }

    public function export(Request $request)
    {
        $rows = $this->filteredChildren($request)->get()->map(function ($child) {
            return [$child->name, $child->dateOfBirth->toDateString(), $child->group->name,
                $child->status, $child->enrolmentDate->toDateString(), $child->guardianName,
                $child->guardianPhone, $child->guardianEmail, $child->emergencyContactName,
                $child->emergencyContactPhone];
        });

        return CsvExport::download('children.csv', ['Child name', 'Date of birth', 'Group', 'Status',
            'Enrolment date', 'Guardian', 'Guardian phone', 'Guardian email', 'Emergency contact', 'Emergency phone'], $rows);
    }

    private function filteredChildren($request)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'group_id' => 'nullable|exists:groups,id',
            'status' => ['nullable', Rule::in(['Active', 'Inactive', 'Withdrawn'])],
        ]);
        $query = Child::with('group')->orderBy('name');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->input('search').'%');
        }
        if ($request->filled('group_id')) {
            $query->where('group_id', $request->input('group_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        return $query;
    }

    private function validateChild($request, $child = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'dateOfBirth' => 'required|date_format:Y-m-d|before_or_equal:today',
            'guardianName' => 'required|string|max:100',
            'guardianPhone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'guardianEmail' => 'nullable|email|max:255',
            'enrolmentDate' => 'required|date_format:Y-m-d|after_or_equal:dateOfBirth|before_or_equal:today',
            'group_id' => 'required|exists:groups,id',
            'emergencyContactName' => 'required|string|max:100',
            'emergencyContactPhone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'emergencyRelationship' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:500',
            'status' => ['required', Rule::in(['Active', 'Inactive', 'Withdrawn'])],
            'lastAttendanceDate' => 'nullable|required_unless:status,Active|date_format:Y-m-d|after_or_equal:enrolmentDate|before_or_equal:today',
        ], [
            'guardianPhone.regex' => 'Enter a 10-digit Indian mobile number starting with 6, 7, 8 or 9.',
            'emergencyContactPhone.regex' => 'Enter a 10-digit Indian mobile number starting with 6, 7, 8 or 9.',
            'lastAttendanceDate.required_unless' => 'Enter the last attendance date for an inactive or withdrawn child.',
        ]);

        if ($data['status'] === 'Active') {
            $data['lastAttendanceDate'] = null;
        }

        if ($child && $child->attendances()->whereDate('attendanceDate', '<', $data['enrolmentDate'])->exists()) {
            throw ValidationException::withMessages(['enrolmentDate' => 'Existing attendance is before this date. Choose a date that preserves the attendance history.']);
        }
        if ($child && $data['lastAttendanceDate'] && $child->attendances()->whereDate('attendanceDate', '>', $data['lastAttendanceDate'])->exists()) {
            throw ValidationException::withMessages(['lastAttendanceDate' => 'Existing attendance is after this date. Choose a date that preserves the attendance history.']);
        }

        return $data;
    }
}
