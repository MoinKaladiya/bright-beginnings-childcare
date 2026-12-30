<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', \App\Http\Middleware\ActiveAccount::class])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/change-password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/change-password', [AuthController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/children/export', [ChildController::class, 'export'])->name('children.export');
    Route::middleware(\App\Http\Middleware\HeadAdmin::class)->group(function () {
        Route::resource('children', ChildController::class)->except(['index', 'show']);
        Route::resource('groups', GroupController::class)->except('show');
        Route::resource('holidays', HolidayController::class)->only(['index', 'store', 'destroy']);
        Route::resource('staff', \App\Http\Controllers\StaffController::class)->except(['show', 'destroy']);
    });
    Route::resource('children', ChildController::class)->only(['index', 'show']);
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::get('/attendance/history', [AttendanceController::class, 'history'])->name('attendance.history');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
});
