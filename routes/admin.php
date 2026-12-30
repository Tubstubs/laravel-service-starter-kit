<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AuditTrailController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SecuritySettingController;
use App\Http\Controllers\Admin\ThemeColorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserDetailsController;
use App\Http\Controllers\Admin\UserLockController;
use App\Http\Controllers\Admin\UserPasswordController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Admin\UserStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('users', [UserController::class, 'index'])->can(Permission::UsersView)->name('users.index');
    Route::delete('users/{user}/lock', [UserLockController::class, 'destroy'])->can(Permission::UsersUnlock)->name('users.lock.destroy');

    // Super Admin only: users.manage is not given to any role, so only Gate::before lets the admin in.
    Route::middleware('can:'.Permission::UsersManage->value)->group(function () {
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserDetailsController::class, 'update'])->name('users.update');
        Route::put('users/{user}/role', [UserRoleController::class, 'update'])->name('users.role.update');
        Route::put('users/{user}/status', [UserStatusController::class, 'update'])->name('users.status.update');
        Route::put('users/{user}/password', [UserPasswordController::class, 'update'])
            ->middleware('throttle:10,1')
            ->name('users.password.update');
    });

    // Super Admin only, the same way (roles.manage is never given to a role).
    Route::middleware('can:'.Permission::RolesManage->value)->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    // Who changed what. People with audit.view look, nobody changes it.
    Route::middleware('can:'.Permission::AuditView->value)->controller(AuditTrailController::class)->group(function () {
        Route::get('audit-trail', 'index')->name('audit-trail.index');
        Route::get('audit-trail/export/{format}', 'export')->can(Permission::ListsExport)->name('audit-trail.export');
        Route::get('audit-trail/{log}', 'show')->whereNumber('log')->name('audit-trail.show');
    });

    // Super Admin only, the same way. These apply to everyone.
    Route::middleware('can:'.Permission::AppSettingsManage->value)->group(function () {
        Route::get('security-settings', [SecuritySettingController::class, 'edit'])->name('security-settings.edit');
        Route::put('security-settings', [SecuritySettingController::class, 'update'])->name('security-settings.update');
        Route::get('theme-color', [ThemeColorController::class, 'edit'])->name('theme-color.edit');
        Route::put('theme-color', [ThemeColorController::class, 'update'])->name('theme-color.update');
    });
});
