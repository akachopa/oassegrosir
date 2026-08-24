<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Settings\AuditLogController;
use App\Http\Controllers\Settings\BrandController;
use App\Http\Controllers\Settings\CompanyController;
use App\Http\Controllers\Settings\OutletController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::post('/context/outlet', [ContextController::class, 'update'])->name('context.outlet');

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/company', [CompanyController::class, 'edit'])
            ->middleware('permission:settings.company.view')
            ->name('company.edit');
        Route::put('/company', [CompanyController::class, 'update'])
            ->middleware('permission:settings.company.update')
            ->name('company.update');

        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:settings.users.view')
            ->name('users.index');
        Route::middleware('permission:settings.users.manage')->group(function (): void {
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        });

        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:settings.roles.view')
            ->name('roles.index');
        Route::middleware('permission:settings.roles.manage')->group(function (): void {
            Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
            Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
            Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
            Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        });

        Route::get('/brands', [BrandController::class, 'index'])
            ->middleware('permission:settings.brands.view')
            ->name('brands.index');
        Route::middleware('permission:settings.brands.manage')->group(function (): void {
            Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
            Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
            Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
        });

        Route::get('/outlets', [OutletController::class, 'index'])
            ->middleware('permission:settings.outlets.view')
            ->name('outlets.index');
        Route::middleware('permission:settings.outlets.manage')->group(function (): void {
            Route::post('/outlets', [OutletController::class, 'store'])->name('outlets.store');
            Route::put('/outlets/{outlet}', [OutletController::class, 'update'])->name('outlets.update');
            Route::delete('/outlets/{outlet}', [OutletController::class, 'destroy'])->name('outlets.destroy');
        });

        Route::get('/audit', [AuditLogController::class, 'index'])
            ->middleware('permission:audit.view')
            ->name('audit.index');
    });
});
