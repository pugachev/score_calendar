<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DayController;
use App\Http\Controllers\DayItemController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\WorryController;
use Illuminate\Support\Facades\Route;

Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store']);
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::get('/email/verify/{id}/{hash}', [VerifyEmailController::class, 'verify'])
    ->whereNumber('id')->middleware('throttle:10,1')->name('verification.verify');

// メールアドレスの確認が済んでいなくても使える画面
Route::middleware(['auth', 'cache.headers:no_store;private'])->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [VerifyEmailController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verify', [VerifyEmailController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');

    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::delete('/account', [AccountController::class, 'destroy'])->middleware('throttle:5,1')->name('account.destroy');
});

// no_store: ログアウト後に「戻る」を押しても内容が見えないようにする
Route::middleware(['auth', 'verified', 'cache.headers:no_store;private'])->group(function () {
    Route::get('/', [DayController::class, 'today'])->name('today');

    Route::pattern('date', '20\d{2}-\d{2}-\d{2}');
    Route::get('/days/{date}', [DayController::class, 'show'])->name('days.show');
    Route::post('/days/{date}/items', [DayItemController::class, 'store'])->name('items.store');
    Route::post('/days/{date}/worries', [WorryController::class, 'store'])->name('worries.store');

    Route::pattern('id', '[0-9]+');
    Route::patch('/items/{id}', [DayItemController::class, 'update'])->name('items.update');
    Route::delete('/items/{id}', [DayItemController::class, 'destroy'])->name('items.destroy');
    Route::post('/worries/{id}/release', [WorryController::class, 'release'])->name('worries.release');

    Route::get('/calendar/{month?}', [CalendarController::class, 'show'])
        ->where('month', '20\d{2}-(0[1-9]|1[0-2])')->name('calendar');

    Route::get('/habits', [HabitController::class, 'index'])->name('habits.index');
    Route::post('/habits', [HabitController::class, 'store'])->name('habits.store');
    Route::delete('/habits/{id}', [HabitController::class, 'destroy'])->name('habits.destroy');
});
