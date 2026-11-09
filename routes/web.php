<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EquipmentController as AdminEquipmentController;
use App\Http\Controllers\Admin\LoanManagementController as AdminLoanManagementController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReturnController as AdminReturnController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\LoanController as StudentLoanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('student.dashboard');
    }
    return redirect()->route('login');
})->name('home');

// Autentikasi Publik (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    // Registrasi publik hanya untuk peran mahasiswa
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Rute Terautentikasi (Mahasiswa & Admin)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Katalog dan Detail Alat
    Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/katalog/{equipment}', [CatalogController::class, 'show'])->name('catalog.show');

    // Profil Pengguna
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Area Mahasiswa
    Route::prefix('mahasiswa')
        ->name('student.')
        ->middleware('role:mahasiswa')
        ->group(function () {
            Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
            Route::get('/peminjaman', [StudentLoanController::class, 'index'])->name('loans.index');
            Route::get('/riwayat', [StudentLoanController::class, 'history'])->name('loans.history');
            Route::get('/peminjaman/buat', [StudentLoanController::class, 'create'])->name('loans.create');
            Route::post('/peminjaman', [StudentLoanController::class, 'store'])->name('loans.store');
            Route::get('/peminjaman/{loan}', [StudentLoanController::class, 'show'])->name('loans.show');
            Route::post('/peminjaman/{loan}/batal', [StudentLoanController::class, 'cancel'])->name('loans.cancel');
        });

    // Area Admin / Petugas Kampus
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

            // Pengelolaan Kategori
            Route::get('/kategori', [AdminCategoryController::class, 'index'])->name('categories.index');
            Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('categories.store');
            Route::put('/kategori/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
            Route::delete('/kategori/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

            // Pengelolaan Unit Alat
            Route::get('/alat', [AdminEquipmentController::class, 'index'])->name('equipment.index');
            Route::get('/alat/buat', [AdminEquipmentController::class, 'create'])->name('equipment.create');
            Route::post('/alat', [AdminEquipmentController::class, 'store'])->name('equipment.store');
            Route::get('/alat/{equipment}/edit', [AdminEquipmentController::class, 'edit'])->name('equipment.edit');
            Route::put('/alat/{equipment}', [AdminEquipmentController::class, 'update'])->name('equipment.update');
            Route::post('/alat/{equipment}/selesai-perawatan', [AdminEquipmentController::class, 'completeMaintenance'])->name('equipment.complete-maintenance');
            Route::post('/alat/{equipment}/toggle-aktif', [AdminEquipmentController::class, 'toggleActive'])->name('equipment.toggle-active');
            Route::delete('/alat/{equipment}', [AdminEquipmentController::class, 'destroy'])->name('equipment.destroy');

            // Pengelolaan Pengajuan & Penyerahan
            Route::get('/pengajuan', [AdminLoanManagementController::class, 'index'])->name('loans.index');
            Route::get('/pengajuan/{loan}', [AdminLoanManagementController::class, 'show'])->name('loans.show');
            Route::post('/pengajuan/{loan}/setujui', [AdminLoanManagementController::class, 'approve'])->name('loans.approve');
            Route::post('/pengajuan/{loan}/tolak', [AdminLoanManagementController::class, 'reject'])->name('loans.reject');
            Route::post('/pengajuan/{loan}/serahkan', [AdminLoanManagementController::class, 'handover'])->name('loans.handover');

            // Pengelolaan Pengembalian
            Route::get('/pengembalian', [AdminReturnController::class, 'index'])->name('returns.index');
            Route::get('/pengembalian/{loan}', [AdminReturnController::class, 'show'])->name('returns.show');
            Route::post('/pengembalian/{loan}', [AdminReturnController::class, 'process'])->name('returns.process');

            // Laporan Peminjaman
            Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');
            Route::get('/laporan/csv', [AdminReportController::class, 'exportCsv'])->name('reports.csv');
        });
});
