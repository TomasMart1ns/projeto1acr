<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GameCrudController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/registar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registar', [AuthController::class, 'register'])->name('register.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [GameController::class, 'index'])->name('game.index');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/partida/iniciar', [GameController::class, 'start'])->name('game.start');
    Route::post('/partida/jogar', [GameController::class, 'play'])->name('game.play');
    Route::post('/partida/local', [GameController::class, 'localPlay'])->name('game.localPlay');
    Route::post('/partida/proximo-jogo', [GameController::class, 'nextGame'])->name('game.nextGame');
    Route::post('/partida/reiniciar', [GameController::class, 'reset'])->name('game.reset');

    Route::resource('partidas', GameCrudController::class)
        ->parameters(['partidas' => 'game'])
        ->names('games');
});
