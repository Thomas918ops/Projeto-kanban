<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\ColumnController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\AuthController;

// Rotas públicas (exemplo: listagem boards)
Route::post('/login', [AuthController::class, 'login']);
Route::post('/refresh', [AuthController::class, 'refresh']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::get('/boards', [BoardController::class, 'index']);
Route::get('/boards/{id}', [BoardController::class, 'show']);

// Rotas protegidas por token (usuário logado)
Route::middleware('auth.token')->group(function () {
    // Boards (só owner, deve implementar checagem dentro do controller)
    Route::post('/boards', [BoardController::class, 'store']);
    Route::patch('/boards/{id}', [BoardController::class, 'update']);
    Route::delete('/boards/{id}', [BoardController::class, 'destroy']);

    // Columns (só owner)
    Route::post('/boards/{id}/columns', [ColumnController::class, 'store']);
    Route::patch('/columns/{id}', [ColumnController::class, 'update']);
    Route::delete('/columns/{id}', [ColumnController::class, 'destroy']);

    // Cards (usuário logado pode criar, editar e deletar)
    Route::post('/boards/{id}/cards', [CardController::class, 'store']);
    Route::patch('/cards/{id}', [CardController::class, 'update']);
    Route::delete('/cards/{id}', [CardController::class, 'destroy']);
});
