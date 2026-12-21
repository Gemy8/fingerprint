<?php

use App\Http\Controllers\Portal\AttendanceController;
use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\PasswordController;
use Illuminate\Support\Facades\Route;

// تُسجَّل هذه المسارات داخل bootstrap/app.php تحت /portal مع مجموعة وسيط خاصة بها.

Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.store');

Route::middleware('portal.account')->group(function (): void {
    Route::get('/', [AttendanceController::class, 'index'])->name('home');
    Route::post('punch', [AttendanceController::class, 'punch'])->name('punch');

    Route::get('password', [PasswordController::class, 'edit'])->name('password');
    Route::post('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
});
