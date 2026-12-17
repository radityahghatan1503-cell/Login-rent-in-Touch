<?php

use App\Http\Controllers\AdminMobilController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenPelangganController;
use App\Http\Controllers\HonorGajiController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\MobilController;
use App\Http\Controllers\PemesananMitraController;
use App\Http\Controllers\PengaturanMitraController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\RiwayatServiceController;
use App\Http\Controllers\SuperAdminAuthController;
use App\Http\Controllers\SupirController;
use App\Http\Controllers\TenantAkunController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\PembayaranController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::get('/superadmin/login', [SuperAdminAuthController::class, 'showLogin'])->name('superadmin.login');
    Route::post('/superadmin/login', [SuperAdminAuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('superadmin.login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Area setelah login
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    // Pelanggan diarahkan ke beranda; mitra & admin ke dashboard masing-masing
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ---- Pelanggan
    Route::middleware('role:pelanggan')->group(function () {
        Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
        Route::get('/mobil/{id}', [BerandaController::class, 'show'])->whereNumber('id')->name('mobil.detail');
        Route::post('/mobil/{id}/booking', [BookingController::class, 'store'])->whereNumber('id')->middleware('throttle:5,1')->name('booking.store');

        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{kode}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::patch('/pesanan/{kode}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');
        Route::get('/pembayaran/{id}',[PembayaranController::class, 'create'])->whereNumber('id')->name('pembayaran.create');
        Route::post('/pembayaran/{id}',[PembayaranController::class, 'store'])->whereNumber('id')->name('pembayaran.store');
        Route::post('/pembayaran/{id}/{paymentId}/status',[PembayaranController::class, 'checkStatus'])->whereNumber('id') ->whereNumber('paymentId') ->middleware('throttle:12,1') ->name('pembayaran.status');
    });

    // ---- Mitra (admin_rental & staff)
    Route::middleware('role:mitra')->prefix('mitra')->name('mitra.')->group(function () {
        Route::resource('mobil', MobilController::class);
        Route::resource('mobil.service', RiwayatServiceController::class)->except(['index', 'show']);
        Route::resource('kategori', KategoriController::class)->except('show');
        Route::resource('supir', SupirController::class)->except('show');
        Route::resource('honor', HonorGajiController::class)->except('show');
        Route::patch('honor/{honor}/bayar', [HonorGajiController::class, 'bayar'])->whereNumber('honor')->name('honor.bayar');

        Route::get('pemesanan', [PemesananMitraController::class, 'index'])->name('pemesanan.index');
        Route::get('pemesanan/{id}', [PemesananMitraController::class, 'show'])->whereNumber('id')->name('pemesanan.show');
        Route::get('pemesanan/{id}/dokumen/{jenis}', [DokumenPelangganController::class, 'show'])->whereNumber('id')->name('pemesanan.dokumen');
        Route::get('pengaturan', [PengaturanMitraController::class, 'edit'])->name('pengaturan.edit');
        Route::put('pengaturan', [PengaturanMitraController::class, 'update'])->name('pengaturan.update');

        Route::patch('pemesanan/{id}/status', [PemesananMitraController::class, 'status'])->whereNumber('id')->name('pemesanan.status');
    });

    // ---- Super admin
    Route::middleware('role:admin')->group(function () {
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('mobil', [AdminMobilController::class, 'index'])->name('mobil.index');
            Route::get('mobil/{mobil}', [AdminMobilController::class, 'show'])->whereNumber('mobil')->name('mobil.show');
            Route::resource('mobil.service', RiwayatServiceController::class)->except(['index', 'show']);
        });

        Route::resource('tenant', TenantController::class);
        Route::post('tenant/{tenant}/akun', [TenantAkunController::class, 'store'])->name('tenant.akun.store');
        Route::patch('tenant/{tenant}/akun/{user}', [TenantAkunController::class, 'toggle'])->name('tenant.akun.toggle');
    });
});
