<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GuruController as AdminGuruController;
use App\Http\Controllers\Admin\JadwalController as AdminJadwalController;
use App\Http\Controllers\Admin\KelasController as AdminKelasController;
use App\Http\Controllers\Admin\MapelController as AdminMapelController;
use App\Http\Controllers\Admin\SiswaController as AdminSiswaController;
use App\Http\Controllers\Admin\TahunAjaranController as AdminTahunAjaranController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\ValidasiController;
use Illuminate\Support\Facades\Route;

// Halaman arahan (Beranda)
Route::get('/', [AuthController::class, 'landing'])->name('landing');

// Login (Email + PIN) & masuk sebagai tamu
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
    Route::post('/masuk-tamu', [AuthController::class, 'masukTamu'])->name('tamu');
});

// Dapat diakses guru, wali kelas, dan tamu (read-only)
Route::middleware('akses')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('bukan_admin')->name('dashboard');
    Route::get('/rekap', [RekapController::class, 'index'])->name('rekap');
});

// Khusus guru & wali kelas (harus login)
Route::middleware('auth')->group(function () {
    Route::middleware('bukan_admin')->group(function () {
        Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
        Route::get('/jadwal/{jadwal}', [JadwalController::class, 'show'])->name('jadwal.show');

        Route::get('/siswa', [SiswaController::class, 'index'])->name('siswa.index');

        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/absensi', [AbsensiController::class, 'store'])->name('absensi.store');

        // Validasi absensi: khusus wali kelas
        Route::middleware('wali')->group(function () {
            Route::get('/validasi', [ValidasiController::class, 'index'])->name('validasi.index');
            Route::put('/validasi/{absensi}', [ValidasiController::class, 'update'])->name('validasi.update');
        });
    });

    Route::get('/rekap/pdf', [RekapController::class, 'pdf'])->name('rekap.pdf');
    Route::get('/rekap/excel', [RekapController::class, 'excel'])->name('rekap.excel');

    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
    Route::put('/pengaturan/pin', [PengaturanController::class, 'ubahPin'])->name('pengaturan.pin');
});

// Khusus Administrator
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('guru', AdminGuruController::class)->except(['show']);
    Route::put('guru/{guru}/reset-pin', [AdminGuruController::class, 'resetPin'])->name('guru.reset-pin');

    Route::resource('kelas', AdminKelasController::class)->except(['show'])->parameters(['kelas' => 'kelas']);

    Route::get('siswa/template', [AdminSiswaController::class, 'templateExcel'])->name('siswa.template');
    Route::post('siswa/import', [AdminSiswaController::class, 'importExcel'])->name('siswa.import');
    Route::post('siswa/pindah-massal', [AdminSiswaController::class, 'pindahMassal'])->name('siswa.pindah-massal');
    Route::resource('siswa', AdminSiswaController::class)->except(['show']);

    Route::resource('mapel', AdminMapelController::class)->except(['show']);

    Route::resource('jadwal', AdminJadwalController::class)->except(['show']);

    Route::put('tahun-ajaran/{tahunAjaran}/aktifkan', [AdminTahunAjaranController::class, 'aktifkan'])->name('tahun-ajaran.aktifkan');
    Route::resource('tahun-ajaran', AdminTahunAjaranController::class)->except(['show'])->parameters(['tahun-ajaran' => 'tahunAjaran']);
});
