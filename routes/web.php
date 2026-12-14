<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pelapor\DashboardController as PelaporDashboardController;
use App\Http\Controllers\Pelapor\FacilityReportController as PelaporFacilityReportController;
use App\Http\Controllers\Petugas\TaskController as PetugasTaskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware(['guest', 'no-cache'])->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active', 'no-cache'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/notifikasi/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::prefix('pelapor')
        ->name('pelapor.')
        ->middleware('role:'.User::ROLE_PELAPOR)
        ->group(function (): void {
            Route::get('/dashboard', PelaporDashboardController::class)->name('dashboard');

            Route::prefix('fasilitas')
                ->name('fasilitas.')
                ->group(function (): void {
                    Route::get('/', [PelaporFacilityReportController::class, 'index'])->name('index');
                    Route::get('/create', [PelaporFacilityReportController::class, 'create'])->name('create');
                    Route::post('/', [PelaporFacilityReportController::class, 'store'])->name('store');
                    Route::get('/{report}', [PelaporFacilityReportController::class, 'show'])->name('show');
                    Route::get('/{report}/edit', [PelaporFacilityReportController::class, 'edit'])->name('edit');
                    Route::patch('/{report}', [PelaporFacilityReportController::class, 'update'])->name('update');
                    Route::post('/{report}/rating', [PelaporFacilityReportController::class, 'storeRating'])->name('rating.store');
                });
        });

    Route::prefix('petugas')
        ->name('petugas.')
        ->middleware('role:'.User::ROLE_PETUGAS)
        ->group(function (): void {
            Route::prefix('tasks')
                ->name('tasks.')
                ->group(function (): void {
                    Route::get('/', [PetugasTaskController::class, 'index'])->name('index');
                    Route::get('/{report}', [PetugasTaskController::class, 'show'])->name('show');
                    Route::patch('/{report}/start', [PetugasTaskController::class, 'start'])->name('start');
                    Route::post('/{report}/complete', [PetugasTaskController::class, 'complete'])->name('complete');
                });
        });

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:'.User::ROLE_ADMIN)
        ->group(function (): void {
            Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        });

    Route::prefix('superadmin')
        ->name('superadmin.')
        ->middleware('role:'.User::ROLE_SUPERADMIN)
        ->group(function (): void {
            Route::get('/dashboard', SuperadminDashboardController::class)->name('dashboard');
        });
});
