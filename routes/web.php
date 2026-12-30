<?php

use App\Enums\Permission;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('auth')->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    // The idle countdown.
    Route::get('session/keep-alive', [SessionController::class, 'keepAlive'])->name('session.keep-alive');
    Route::post('session/expire', [SessionController::class, 'expire'])->name('session.expire');

    // Example module. Viewing and changing are separate permissions.
    Route::get('categories', [CategoryController::class, 'index'])
        ->middleware('can:'.Permission::CategoriesView->value)->name('categories.index');
    Route::get('categories/export/{format}', [CategoryController::class, 'export'])
        ->middleware(['can:'.Permission::CategoriesView->value, 'can:'.Permission::ListsExport->value])->name('categories.export');

    Route::middleware('can:'.Permission::CategoriesManage->value)->group(function () {
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
