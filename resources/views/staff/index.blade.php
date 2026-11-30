@extends('layouts.app')
@section('title', 'Manage Staff')
@section('subtitle', 'Create staff logins and manage access to the centre.')
@section('actions')<a class="btn btn-primary" href="{{ route('staff.create') }}">+ Add Staff</a>@endsection
@section('content')
    <section class="panel">
        <div class="panelHeader"><h2>Staff accounts <span class="countBadge">{{ $staff->total() }}</span></h2></div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($staff as $member)
                        <tr>
                            <td>{{ $member->name }}<small class="cellNote">Staff Admin</small></td>
                            <td>{{ $member->username }}</td><td>{{ $member->email }}</td>
                            <td><x-status :value="$member->isActive ? 'Active' : 'Inactive'" /></td>
                            <td><a href="{{ route('staff.edit', $member) }}">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="emptyState">No staff accounts yet. Add a staff member to get started.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="paginationArea">{{ $staff->links() }}</div>
    </section>
    <p class="text-secondary mt-3">Staff can view children, manage attendance and view reports. Deactivate an account to stop its access while keeping attendance records.</p>
@endsection
