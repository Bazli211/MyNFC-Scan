<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\FineStatusController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\StickerController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Auth::routes(['register' => config('auth.allow_student_registration', false)]);
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login'])->middleware('throttle:30,1,login');
Route::get('/home', [HomeController::class, 'index'])->name('home');

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::view('/student/dashboard', 'student.dashboard')->name('student.dashboard');
    Route::get('/profile', [StudentController::class, 'editProfile'])->name('profile.edit');
    Route::post('/profile', [StudentController::class, 'updateProfile'])->name('profile.update');

    Route::resource('vehicles', VehicleController::class);
    Route::get('/stickers', [StickerController::class, 'index'])->name('stickers.index');
    Route::get('/stickers/create', [StickerController::class, 'create'])->name('stickers.create');
    Route::post('/stickers', [StickerController::class, 'store'])->middleware('throttle:5,1,sticker-request')->name('stickers.store');
    Route::get('/stickers/{unique_id}/renew', [StickerController::class, 'renew'])->name('stickers.renew');

    Route::get('/fine-status', [FineStatusController::class, 'index'])->name('fine_status.index');
    Route::get('/fine-status/{id}', [FineStatusController::class, 'show'])->name('fine_status.show');
});

Route::middleware(['auth', 'role:staff'])->group(function () {
    Route::view('/police/dashboard', 'police.dashboard')->name('police.dashboard');
    Route::view('/nfc-scan', 'frontend')->name('nfc.scan');
    Route::view('/nfc/write', 'NFCWrite')->name('nfc.write');
    Route::post('/nfc/write/verify', [StickerController::class, 'verifyForWriting'])
        ->middleware('throttle:60,1,nfc')->name('nfc.write.verify');
    Route::post('/scan', [FineController::class, 'scan'])->middleware('throttle:60,1,nfc')->name('fines.scan');

    Route::get('fines/manual', [FineController::class, 'manual'])->name('fines.manual');
    Route::resource('fines', FineController::class);

    Route::get('/police/stickers', [StickerController::class, 'policeIndex'])->name('police.stickers.index');
    Route::get('/police/stickers/{id}', [StickerController::class, 'show'])->name('police.stickers.show');
    Route::post('/police/stickers/{unique_id}/approve', [StickerController::class, 'approve'])->name('police.stickers.approve');
    Route::post('/police/stickers/{unique_id}/reject', [StickerController::class, 'reject'])->name('police.stickers.reject');
});
