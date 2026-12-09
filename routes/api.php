<?php

use App\Presentation\Http\Controllers\AccountController;
use App\Presentation\Http\Controllers\AuthController;
use App\Presentation\Http\Controllers\FamilyController;
use App\Presentation\Http\Controllers\ShoppingListController;
use App\Presentation\Http\Controllers\SocialAuthController;
use App\Presentation\Http\Controllers\TaskController;
use App\Presentation\Http\Controllers\TransactionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // OAuth маршруты (VK, Google, Yandex)
    Route::get('/{provider}/redirect', [SocialAuthController::class, 'redirect']);
    Route::get('/{provider}/callback', [SocialAuthController::class, 'callback']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::get('/user', fn(Request $request) => $request->user());

    Route::get('/tasks', [TaskController::class, 'index']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::patch('/tasks/{id}/status', [TaskController::class, 'updateStatus']);

    Route::post('/families', [FamilyController::class, 'store']);
    Route::put('/families/{id}', [FamilyController::class, 'update']);
    Route::post('/families/join', [FamilyController::class, 'join']);
    Route::delete('/families/{family}/members/{user}', [FamilyController::class, 'removeMember']);

    Route::get('/accounts', [AccountController::class, 'index']);
    Route::get('/accounts/{id}', [AccountController::class, 'show']);
    Route::post('/accounts', [AccountController::class, 'store']);
    Route::put('/accounts/{id}', [AccountController::class, 'update']);
    Route::delete('/accounts/{id}', [AccountController::class, 'destroy']);
    Route::get('/accounts/{id}/transactions', [AccountController::class, 'transactions']);

    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/{id}', [TransactionController::class, 'show']);
    Route::post('/transactions', [TransactionController::class, 'store']);
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy']);
    Route::put('/transactions/{id}', [TransactionController::class, 'update']);

    Route::get('/shopping-lists', [ShoppingListController::class, 'index']);
    Route::post('/shopping-lists', [ShoppingListController::class, 'store']);
    Route::get('/shopping-lists/{id}', [ShoppingListController::class, 'show']);
    Route::delete('/shopping-lists/{id}', [ShoppingListController::class, 'destroy']);
    Route::get('/shopping-lists/{id}/history', [ShoppingListController::class, 'history']);
    Route::post('/shopping-lists/{id}/items', [ShoppingListController::class, 'addItem']);
    Route::put('/shopping-lists/{listId}/items/{itemId}', [ShoppingListController::class, 'updateItem']);
    Route::patch('/shopping-lists/{listId}/items/{itemId}/toggle', [ShoppingListController::class, 'toggleItem']);
    Route::delete('/shopping-lists/{listId}/items/{itemId}', [ShoppingListController::class, 'deleteItem']);});
