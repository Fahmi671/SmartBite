<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandPredictionController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\ModifierController;
use App\Http\Controllers\QrPaymentController;
use App\Http\Controllers\SalesAnalyticsController;
use App\Http\Controllers\StaffAccountController;
use Illuminate\Support\Facades\Route;



Route::get('/', function () {
    return view('Auth.ManagerLogin');
})->name('login');

Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout']);

// Every Manager page below requires an active session (redirects to the
// login page otherwise) and is marked non-cacheable, so the browser's back
// button can't show a stale authenticated page after logout.
Route::middleware(['auth', 'user-status', 'role:Manager', 'no-cache'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/analytics', [SalesAnalyticsController::class, 'index']);

    Route::get('/qr-payment', [QrPaymentController::class, 'show']);
    Route::post('/qr-payment', [QrPaymentController::class, 'store']);

    Route::get('/menu/items', [MenuItemController::class, 'index']);
    Route::get('/menu/items/add', [MenuItemController::class, 'create']);
    Route::post('/menu/items/add', [MenuItemController::class, 'store']);
    Route::get('/menu/items/{id}', [MenuItemController::class, 'show']);
    Route::get('/menu/items/{id}/edit', [MenuItemController::class, 'edit']);
    Route::post('/menu/items/{id}/edit', [MenuItemController::class, 'update']);
    Route::post('/menu/items/{id}/delete', [MenuItemController::class, 'destroy']);

    Route::get('/menu/categories', [CategoryController::class, 'index']);
    Route::get('/menu/categories/add', [CategoryController::class, 'create']);
    Route::post('/menu/categories/add', [CategoryController::class, 'store']);
    Route::get('/menu/categories/{id}/edit', [CategoryController::class, 'edit']);
    Route::post('/menu/categories/{id}/edit', [CategoryController::class, 'update']);
    Route::post('/menu/categories/{id}/delete', [CategoryController::class, 'destroy']);

    Route::get('/menu/modifiers', [ModifierController::class, 'index']);
    Route::get('/menu/modifiers/add', [ModifierController::class, 'create']);
    Route::post('/menu/modifiers/add', [ModifierController::class, 'store']);
    Route::get('/menu/modifiers/{id}/edit', [ModifierController::class, 'edit']);
    Route::post('/menu/modifiers/{id}/edit', [ModifierController::class, 'update']);
    Route::post('/menu/modifiers/{id}/delete', [ModifierController::class, 'destroy']);

    Route::get('/staff', [StaffAccountController::class, 'index']);
    Route::get('/staff/add', [StaffAccountController::class, 'create']);
    Route::post('/staff/add', [StaffAccountController::class, 'store']);
    Route::get('/staff/{id}/edit', [StaffAccountController::class, 'edit']);
    Route::post('/staff/{id}/edit', [StaffAccountController::class, 'update']);
    Route::post('/staff/{id}/delete', [StaffAccountController::class, 'destroy']);

    Route::get('/inventory', [IngredientController::class, 'index']);
    Route::get('/inventory/add', [IngredientController::class, 'create']);
    Route::post('/inventory/add', [IngredientController::class, 'store']);
    Route::get('/inventory/{id}/edit', [IngredientController::class, 'edit']);
    Route::post('/inventory/{id}/edit', [IngredientController::class, 'update']);
    Route::post('/inventory/{id}/delete', [IngredientController::class, 'destroy']);

    Route::get('/demand-prediction', [DemandPredictionController::class, 'index']);
    Route::post('/demand-prediction/generate', [DemandPredictionController::class, 'generate']);
});

