<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FacilityReportController as AdminFacilityReportController;
use App\Http\Controllers\Admin\ItemClaimController as AdminItemClaimController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Admin\LostFoundController as AdminLostFoundController;
use App\Http\Controllers\Admin\RecapExportController as AdminRecapExportController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LostFoundController as PublicLostFoundController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pelapor\DashboardController as PelaporDashboardController;
use App\Http\Controllers\Pelapor\FacilityReportController as PelaporFacilityReportController;
use App\Http\Controllers\Pelapor\ItemClaimController as PelaporItemClaimController;
use App\Http\Controllers\Pelapor\LostFoundController as PelaporLostFoundController;
use App\Http\Controllers\Petugas\TaskController as PetugasTaskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Superadmin\AuditLogController as SuperadminAuditLogController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\UserController as SuperadminUserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// Zona publik: statistik agregat & katalog barang anonim (tanpa identitas pelapor).
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::prefix('lost-found')
    ->name('lost-found.')
    ->group(function (): void {
        Route::get('/', [PublicLostFoundController::class, 'index'])->name('index');
        Route::get('/{item}', [PublicLostFoundController::class, 'show'])
            ->whereNumber('item')
            ->name('show');
    });

// Khusus tamu; sengaja tanpa rute /register karena akun hanya dibuat oleh Superadmin.
Route::middleware(['guest', 'no-cache'])->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Zona login (wajib aktif & anti-cache); seluruh mutasi tanpa rute DELETE (Zero-DELETE).
Route::middleware(['auth', 'active', 'no-cache'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/notifikasi/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Ditempatkan di luar prefix pelapor agar URL publik /lost-found/{item}/claims tetap rapi.
    Route::post('/lost-found/{item}/claims', [PelaporItemClaimController::class, 'store'])
        ->middleware('role:'.User::ROLE_PELAPOR)
        ->name('pelapor.claims.store');

    // Wilayah Pelapor (mahasiswa & dosen): hanya kelola laporan dan klaim milik sendiri.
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

            Route::prefix('lost-found')
                ->name('lost-found.')
                ->group(function (): void {
                    Route::get('/', [PelaporLostFoundController::class, 'index'])->name('index');
                    Route::get('/create', [PelaporLostFoundController::class, 'create'])->name('create');
                    Route::post('/', [PelaporLostFoundController::class, 'store'])->name('store');
                    Route::get('/{item}/edit', [PelaporLostFoundController::class, 'edit'])->name('edit');
                    Route::patch('/{item}', [PelaporLostFoundController::class, 'update'])->name('update');
                });

            Route::get('/klaim-saya', [PelaporItemClaimController::class, 'index'])->name('claims.index');
        });

    // Wilayah Petugas Sarpras: hanya tiket perbaikan yang ditugaskan kepadanya.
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

    // Wilayah Admin Sarpras: operasional tiket, master data (soft deactivation), klaim, & export CSV.
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:'.User::ROLE_ADMIN)
        ->group(function (): void {
            Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
            Route::get('/rekap/export', AdminRecapExportController::class)->name('rekap.export');

            Route::prefix('fasilitas')
                ->name('fasilitas.')
                ->group(function (): void {
                    Route::get('/', [AdminFacilityReportController::class, 'index'])->name('index');
                    Route::get('/{report}', [AdminFacilityReportController::class, 'show'])
                        ->whereNumber('report')
                        ->name('show');
                    Route::patch('/{report}/verify', [AdminFacilityReportController::class, 'verify'])
                        ->whereNumber('report')
                        ->name('verify');
                    Route::patch('/{report}/review', [AdminFacilityReportController::class, 'reviewCompletion'])
                        ->whereNumber('report')
                        ->name('review');
                });

            Route::prefix('locations')
                ->name('locations.')
                ->group(function (): void {
                    Route::get('/', [AdminLocationController::class, 'index'])->name('index');
                    Route::get('/create', [AdminLocationController::class, 'create'])->name('create');
                    Route::post('/', [AdminLocationController::class, 'store'])->name('store');
                    Route::get('/{location}/edit', [AdminLocationController::class, 'edit'])
                        ->whereNumber('location')
                        ->name('edit');
                    Route::patch('/{location}', [AdminLocationController::class, 'update'])
                        ->whereNumber('location')
                        ->name('update');
                    Route::patch('/{location}/toggle', [AdminLocationController::class, 'toggleActive'])
                        ->whereNumber('location')
                        ->name('toggle');
                });

            Route::prefix('categories')
                ->name('categories.')
                ->group(function (): void {
                    Route::get('/', [AdminCategoryController::class, 'index'])->name('index');
                    Route::get('/create', [AdminCategoryController::class, 'create'])->name('create');
                    Route::post('/', [AdminCategoryController::class, 'store'])->name('store');
                    Route::get('/{category}/edit', [AdminCategoryController::class, 'edit'])
                        ->whereNumber('category')
                        ->name('edit');
                    Route::patch('/{category}', [AdminCategoryController::class, 'update'])
                        ->whereNumber('category')
                        ->name('update');
                    Route::patch('/{category}/toggle', [AdminCategoryController::class, 'toggleActive'])
                        ->whereNumber('category')
                        ->name('toggle');
                });

            Route::prefix('lost-found')
                ->name('lost-found.')
                ->group(function (): void {
                    Route::get('/', [AdminLostFoundController::class, 'index'])->name('index');
                    Route::get('/create', [AdminLostFoundController::class, 'create'])->name('create');
                    Route::post('/', [AdminLostFoundController::class, 'store'])->name('store');
                    Route::get('/{item}/edit', [AdminLostFoundController::class, 'edit'])->name('edit');
                    Route::patch('/{item}', [AdminLostFoundController::class, 'update'])->name('update');
                });

            Route::prefix('claims')
                ->name('claims.')
                ->group(function (): void {
                    Route::get('/', [AdminItemClaimController::class, 'index'])->name('index');
                    Route::get('/{claim}', [AdminItemClaimController::class, 'show'])->name('show');
                    Route::patch('/{claim}/verify', [AdminItemClaimController::class, 'verify'])->name('verify');
                });
        });

    // Wilayah Superadmin: manajemen akun & pantau audit log (read-only).
    Route::prefix('superadmin')
        ->name('superadmin.')
        ->middleware('role:'.User::ROLE_SUPERADMIN)
        ->group(function (): void {
            Route::get('/dashboard', SuperadminDashboardController::class)->name('dashboard');

            Route::prefix('users')
                ->name('users.')
                ->group(function (): void {
                    Route::get('/', [SuperadminUserController::class, 'index'])->name('index');
                    Route::get('/create', [SuperadminUserController::class, 'create'])->name('create');
                    Route::post('/', [SuperadminUserController::class, 'store'])->name('store');
                    Route::get('/{user}/edit', [SuperadminUserController::class, 'edit'])
                        ->whereNumber('user')
                        ->name('edit');
                    Route::patch('/{user}', [SuperadminUserController::class, 'update'])
                        ->whereNumber('user')
                        ->name('update');
                    Route::put('/{user}/password', [SuperadminUserController::class, 'resetPassword'])
                        ->whereNumber('user')
                        ->name('password.reset');
                    Route::patch('/{user}/toggle', [SuperadminUserController::class, 'toggleActive'])
                        ->whereNumber('user')
                        ->name('toggle');
                });

            Route::prefix('audit-logs')
                ->name('audit-logs.')
                ->group(function (): void {
                    Route::get('/', [SuperadminAuditLogController::class, 'index'])->name('index');
                    Route::get('/{auditLog}', [SuperadminAuditLogController::class, 'show'])
                        ->whereNumber('auditLog')
                        ->name('show');
                });
        });
});
