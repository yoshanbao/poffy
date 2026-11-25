<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\WeatherController;
use App\Http\Middleware\PlayerSession;
use Illuminate\Support\Facades\Route;

Route::middleware(PlayerSession::class)->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/weather', [WeatherController::class, 'show'])->middleware('throttle:weather')->name('weather.show');
    Route::get('/collection', [HomeController::class, 'collection'])->name('collection');
    Route::get('/history', [HomeController::class, 'history'])->name('history');
    Route::get('/how-to-play', [HomeController::class, 'guide'])->name('guide');

    Route::middleware('guest')->group(function () {
        Route::get('/forgot-password', [AuthController::class, 'forgotForm'])->name('password.request');
        Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:accounts')->name('password.email');
        Route::post('/recover-with-code', [AuthController::class, 'recoverWithCode'])->middleware('throttle:accounts')->name('password.code');
        Route::get('/reset-password/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
        Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:accounts')->name('password.update');
        Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:accounts')->block();
        Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:accounts')->block();
    });
    Route::middleware('auth')->group(function () {
        Route::get('/account/recovery', [AuthController::class, 'recoveryForm'])->name('account.recovery')->block();
        Route::post('/account/recovery', [AuthController::class, 'generateCode'])->middleware('throttle:6,1,generate-code')->name('account.recovery.generate')->block();
    });
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout')->block();

    Route::post('/quizzes', [GameController::class, 'store'])->middleware('throttle:starts')->name('game.store')->block();
    Route::get('/quizzes/{id}', [GameController::class, 'show'])->name('game.show');
    Route::post('/quizzes/{id}/end', [GameController::class, 'end'])->name('game.end')->block();
    Route::post('/quizzes/{id}/begin', [GameController::class, 'begin'])->name('game.begin')->block();
    Route::post('/quizzes/{id}/answer', [GameController::class, 'answer'])->name('game.answer')->block();
    Route::post('/quizzes/{id}/next', [GameController::class, 'next'])->name('game.next')->block();
    Route::get('/quizzes/{id}/result', [GameController::class, 'result'])->name('game.result');
});
