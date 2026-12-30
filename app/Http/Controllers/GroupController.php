<?php

namespace App\Http\Controllers;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function index()
    {
        $groups = Group::withCount('children')->orderBy('name')->paginate(12);
        return view('groups.index', compact('groups'));
    }

    public function create()
    {
        return view('groups.form', ['group' => new Group]);
    }

    public function store(Request $request)
    {
        Group::create($this->validateGroup($request));
        return redirect()->route('groups.index')->with('success', 'Group added successfully.');
    }

    public function edit(Group $group)
    {
        return view('groups.form', compact('group'));
    }

    public function update(Request $request, Group $group)
    {
        $group->update($this->validateGroup($request, $group));
        return redirect()->route('groups.index')->with('success', 'Group updated successfully.');
    }

    public function destroy(Group $group)
    {
        if ($group->children()->exists()) {
            return back()->with('error', 'Move all assigned children to another group before deleting this group.');
        }
        $group->delete();
        return redirect()->route('groups.index')->with('success', 'Group deleted successfully.');
    }

    private function validateGroup($request, $group = null)
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('groups')->ignore($group)],
            'description' => 'nullable|string|max:255',
        ]);
    }
}
