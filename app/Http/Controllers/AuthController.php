<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate(['username' => 'required|string|max:50', 'password' => 'required|string']);
        $loginKey = strtolower($request->input('username')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($loginKey, 5)) {
            throw ValidationException::withMessages(['username' => 'Too many attempts. Please try again in one minute.']);
        }

        if (!Auth::attempt(array_merge($credentials, ['isActive' => true]))) {
            RateLimiter::hit($loginKey, 60);
            throw ValidationException::withMessages(['username' => 'The username or password is incorrect, or the account is inactive.']);
        }

        RateLimiter::clear($loginKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function editPassword()
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'currentPassword' => 'required|string|current_password',
            'newPassword' => 'required|string|min:8|max:72|different:currentPassword',
            'confirmPassword' => 'required|string|same:newPassword',
        ], [
            'currentPassword.current_password' => 'The current password is incorrect.',
            'confirmPassword.same' => 'The new passwords do not match.',
        ]);

        $user = $request->user();
        $user->update(['password' => $data['newPassword']]);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Password changed successfully. Please sign in with your new password.');
    }
}
