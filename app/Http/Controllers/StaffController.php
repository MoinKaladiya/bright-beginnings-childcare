<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        $staff = User::where('role', 'staffAdmin')->orderBy('name')->paginate(15);
        return view('staff.index', compact('staff'));
    }

    public function create()
    {
        $staff = new User(['isActive' => true]);
        return view('staff.form', compact('staff'));
    }

    public function store(Request $request)
    {
        $data = $this->validateStaff($request, new User());
        $data['role'] = 'staffAdmin';
        User::create($data);
        return redirect()->route('staff.index')->with('success', 'Staff account created successfully.');
    }

    public function edit(User $staff)
    {
        abort_unless($staff->role === 'staffAdmin', 404);
        return view('staff.form', compact('staff'));
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($staff->role === 'staffAdmin', 404);
        $data = $this->validateStaff($request, $staff);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $staff->update($data);
        if (!$staff->isActive || isset($data['password'])) {
            DB::table('sessions')->where('user_id', $staff->id)->delete();
        }
        return redirect()->route('staff.index')->with('success', 'Staff account updated successfully.');
    }

    private function validateStaff(Request $request, $staff)
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users')->ignore($staff->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($staff->id)],
            'password' => [$staff->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:72', 'confirmed'],
            'isActive' => 'required|boolean',
        ]);
    }
}
