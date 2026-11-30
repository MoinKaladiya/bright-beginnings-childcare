@extends('layouts.app')
@section('title', $staff->exists ? 'Edit Staff' : 'Add Staff')
@section('subtitle', 'Each staff member signs in with their own username and password.')
@section('content')
    <form class="panel p-4 narrowForm" method="post" action="{{ $staff->exists ? route('staff.update', $staff) : route('staff.store') }}">
        @csrf
        @if ($staff->exists) @method('PUT') @endif
        <x-field name="name" label="Full name" :value="$staff->name" :required="true" maxlength="100" />
        <x-field name="username" label="Username" :value="$staff->username" :required="true" maxlength="50" autocomplete="off" />
        <p class="small text-secondary">Use letters, numbers, dots, hyphens or underscores without spaces.</p>
        <x-field name="email" label="Email" type="email" :value="$staff->email" :required="true" maxlength="255" />
        @if ($staff->exists)<p class="small text-secondary">Leave both password fields empty to keep the current password. Setting a new password signs the staff member out.</p>@endif
        <x-field name="password" label="Password" type="password" :required="!$staff->exists" minlength="8" maxlength="72" autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirm password" type="password" :required="!$staff->exists" maxlength="72" autocomplete="new-password" />
        <div class="mb-4">
            <label for="isActive" class="form-label">Account status</label>
            <select id="isActive" name="isActive" class="form-select" required>
                <option value="1" @selected(old('isActive', $staff->isActive) == 1)>Active</option>
                <option value="0" @selected(old('isActive', $staff->isActive) == 0)>Inactive</option>
            </select>
            @error('isActive')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="d-flex gap-2"><button class="btn btn-primary">{{ $staff->exists ? 'Save Changes' : 'Add Staff' }}</button><a class="btn btn-light" href="{{ route('staff.index') }}">Cancel</a></div>
    </form>
@endsection
