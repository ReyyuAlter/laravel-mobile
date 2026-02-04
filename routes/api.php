<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CriteriaController;
use App\Http\Controllers\Api\AlternativeController;
use App\Http\Controllers\Api\AlternativeValueController;
use App\Http\Controllers\Api\TopsisResultController;
use App\Http\Controllers\Api\TopsisController; // ✅ TAMBAH INI

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Semua endpoint API untuk aplikasi SPK (TOPSIS)
| Gunakan Sanctum untuk autentikasi token.
|
*/

// ==========================
// 🧑‍💻 AUTH (tanpa middleware)
// ==========================
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
});

// ==========================
// 🔐 ROUTE TERPROTEKSI (HARUS LOGIN)
// ==========================
Route::middleware('auth.api')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::apiResource('criteria', CriteriaController::class);
    Route::apiResource('alternatives', AlternativeController::class);
    Route::apiResource('alternative-values', AlternativeValueController::class);

    Route::prefix('topsis')->group(function () {
        Route::post('/calculate', [TopsisController::class, 'calculate'])->name('topsis.calculate');
        Route::post('/compute', [TopsisResultController::class, 'compute'])->name('topsis.compute');
        Route::get('/results', [TopsisResultController::class, 'index'])->name('topsis.results');
        Route::delete('/results', [TopsisResultController::class, 'destroyAll'])->name('topsis.reset');
    });
});

