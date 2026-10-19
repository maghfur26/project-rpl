<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\LapanganController;
use App\Http\Controllers\MidtransCallbackController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiwayatController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/lapangan', [LapanganController::class, 'index'])->name('lapangan.index');
Route::get('/lapangan/{field}', [LapanganController::class, 'show'])->name('lapangan.show');
Route::get('/jadwal', [JadwalController::class, 'show'])->name('jadwal.show');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/booking/{field}', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/pembayaran/{booking}', [PembayaranController::class, 'show'])->name('pembayaran.show');
    Route::post('/pembayaran/{booking}', [PembayaranController::class, 'upload'])->name('pembayaran.upload');
    Route::post('/pembayaran/{booking}/midtrans', [PembayaranController::class, 'midtrans'])->name('pembayaran.midtrans');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    Route::get('/riwayat/{booking}', [RiwayatController::class, 'show'])->name('riwayat.show');
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/{notification}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/file/bukti/{payment}', [FileController::class, 'bukti'])->middleware('auth')->name('file.bukti');

Route::post('/midtrans/callback', MidtransCallbackController::class)->name('midtrans.callback');
Route::get('/midtrans/uji/{payment}', [MidtransCallbackController::class, 'uji'])->name('midtrans.uji');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/booking', [AdminBookingController::class, 'index'])->name('booking.index');
    Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');
    Route::post('/pembayaran/{payment}/setujui', [AdminPembayaranController::class, 'setujui'])->name('pembayaran.setujui');
    Route::post('/pembayaran/{payment}/tolak', [AdminPembayaranController::class, 'tolak'])->name('pembayaran.tolak');
});

require __DIR__.'/auth.php';
