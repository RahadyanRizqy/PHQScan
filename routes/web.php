<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminClassController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminQueueController;
use App\Http\Controllers\PublicQueueController;
use App\Services\ServiceStatusService;
use Illuminate\Support\Facades\Route;

// Halaman fallback saat layanan PHQScan dimatikan admin
Route::get('/off', function (ServiceStatusService $serviceStatus) {
    if ($serviceStatus->isEnabled()) {
        return redirect()->route('home');
    }

    return view('service-off');
})->name('service.off');

// Portal Publik Wali Murid (Tanpa Login, Berbasis Browser Storage device_token UUID)
Route::middleware('service.enabled')->group(function () {
    Route::get('/', [PublicQueueController::class, 'index'])->name('home');
    Route::get('/queue/current', [PublicQueueController::class, 'current'])->name('queue.current');
    Route::post('/queue/scan', [PublicQueueController::class, 'scan'])->name('queue.scan');
    Route::get('/queue/ticket-image', [PublicQueueController::class, 'ticketImage'])->name('queue.image');
    Route::get('/queue/download', [PublicQueueController::class, 'download'])->name('queue.download');
});

// Portal Admin / Guru (Tetap aktif meskipun layanan publik OFF)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/service-status', [AdminDashboardController::class, 'toggleService'])->name('service.toggle');

        // Kelola 14 Kelas & QR Code (1A-6B)
        Route::get('/classes', [AdminClassController::class, 'index'])->name('classes.index');
        Route::post('/classes', [AdminClassController::class, 'store'])->name('classes.store');
        Route::put('/classes/{schoolClass}', [AdminClassController::class, 'update'])->name('classes.update');
        Route::post('/classes/{schoolClass}/regenerate-code', [AdminClassController::class, 'regenerateCode'])->name('classes.regenerate-code');
        Route::delete('/classes/{schoolClass}', [AdminClassController::class, 'destroy'])->name('classes.destroy');
        Route::get('/classes/{schoolClass}/qr-download', [AdminClassController::class, 'qrDownload'])->name('classes.qr-download');
        Route::get('/classes/{schoolClass}/qr-print', [AdminClassController::class, 'qrPrint'])->name('classes.qr-print');

        // Kelola & Pantau Antrean Konsultasi
        Route::get('/queues', [AdminQueueController::class, 'index'])->name('queues.index');
        Route::patch('/queues/{queue}/status', [AdminQueueController::class, 'updateStatus'])->name('queues.status');
        Route::delete('/queues/reset', [AdminQueueController::class, 'reset'])->name('queues.reset');
        Route::delete('/system/reset', [AdminQueueController::class, 'resetSystem'])->name('system.reset');
        Route::delete('/queues/{queue}', [AdminQueueController::class, 'destroy'])->name('queues.destroy');
        Route::get('/queues/{queue}/image', [AdminQueueController::class, 'image'])->name('queues.image');
        Route::get('/queues/{queue}/download', [AdminQueueController::class, 'download'])->name('queues.download');
    });
});
