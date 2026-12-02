<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SetupController;
use App\Http\Controllers\ClubLogoController;
use App\Http\Controllers\LogoController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsureClubConfigured;
use Illuminate\Support\Facades\Route;

/*
| Admin back office: only reachable on its own host name.
*/
Route::domain(config('site.admin_domain'))->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('auth')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.settings'))->name('home');

        Route::get('/setup/club', [SetupController::class, 'club'])->name('setup.club');
        Route::post('/setup/club', [SetupController::class, 'saveClub'])->name('setup.club.save');
        Route::get('/setup/colors', [SetupController::class, 'colors'])->name('setup.colors');
        Route::post('/setup/colors', [SetupController::class, 'saveColors'])->name('setup.colors.save');

        Route::middleware(EnsureClubConfigured::class)->group(function () {
            Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
            Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::post('/sync', [SettingsController::class, 'sync'])->name('sync');
            Route::post('/settings/logo', [SettingsController::class, 'uploadLogo'])->name('logo.upload');
            Route::post('/settings/logo/remove', [SettingsController::class, 'removeLogo'])->name('logo.remove');
        });
    });
});

/*
| Public results site.
*/
Route::domain(config('site.public_domain'))->group(function () {
    Route::get('/', [SiteController::class, 'home'])->name('site.home');
});

// Cached club logos, available on both hosts.
Route::get('/logos/{id}', LogoController::class)
    ->where('id', '[0-9a-fA-F-]{36}')
    ->name('logo');

// Logo uploaded from the admin (versioned URL).
Route::get('/club-logo', ClubLogoController::class)->name('club-logo');
