<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthReadingController;
use App\Http\Controllers\Api\TrendController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas da API (prefixo /api)
|--------------------------------------------------------------------------
| Convenção RESTful: verbos HTTP corretos, URIs semânticas e respostas
| padronizadas. Rate limiting protege contra abuso/força bruta (OWASP).
*/

// --- Públicas (autenticação) ---------------------------------------------
// Throttle agressivo no login mitiga força bruta de credenciais (A07).
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// --- Protegidas (exigem token Sanctum) -----------------------------------
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
    // Sessão
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Leituras de saúde (entrada de dados + dashboard)
    Route::get('/readings', [HealthReadingController::class, 'index']);
    Route::post('/readings', [HealthReadingController::class, 'store']);
    Route::get('/readings/{id}', [HealthReadingController::class, 'show'])
        ->whereNumber('id');

    // Feature diferencial: tendências e anomalias por IA
    Route::get('/trends', [TrendController::class, 'index']);
});
