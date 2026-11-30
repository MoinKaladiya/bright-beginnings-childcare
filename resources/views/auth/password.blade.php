@extends('layouts.app')
@section('title', 'Change Password')
@section('subtitle', 'Update the password for your admin account.')
@section('content')
    <form class="panel p-4 narrowForm" method="post" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')
        <p class="mb-4">Signed in as <strong>{{ auth()->user()->username }}</strong></p>
        <x-field name="currentPassword" label="Current password" type="password"
            autocomplete="current-password" :required="true" />
        <x-field name="newPassword" label="New password" type="password"
            autocomplete="new-password" minlength="8" maxlength="72" :required="true" />
        <x-field name="confirmPassword" label="Confirm new password" type="password"
            autocomplete="new-password" minlength="8" maxlength="72" :required="true" />
        <p class="small text-secondary">Use 8–72 characters. After saving, sign in again with your new password.</p>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Change Password</button>
            <a class="btn btn-light" href="{{ route('dashboard') }}">Cancel</a>
        </div>
    </form>
@endsection
