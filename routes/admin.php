<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ThemeColorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserPasswordController;
use Illuminate\Support\Facades\Route;

// Super Admin only: users.manage is not given to any role, so only Gate::before lets the admin in.
Route::middleware(['auth', 'can:users.manage'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('users.index');

    Route::put('users/{user}/password', [UserPasswordController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('users.password.update');
});

// Super Admin only, the same way (roles.manage is never given to a role).
Route::middleware(['auth', 'can:roles.manage'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
});

// Super Admin only, the same way. The color applies to everyone, the login page included.
Route::put('admin/theme-color', [ThemeColorController::class, 'update'])
    ->middleware(['auth', 'can:app-settings.manage'])
    ->name('admin.theme-color.update');
