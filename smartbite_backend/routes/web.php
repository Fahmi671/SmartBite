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
Route::middleware(['auth', 'no-cache'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/analytics', [SalesAnalyticsController::class, 'index']);

    Route::get('/qrimage', [QrPaymentController::class, 'show']);
    Route::post('/qrimage', [QrPaymentController::class, 'store']);

    Route::get('/menu/listmenuitem', [MenuItemController::class, 'index']);
    Route::get('/menu/additem', [MenuItemController::class, 'create']);
    Route::post('/menu/additem', [MenuItemController::class, 'store']);
    Route::get('/menu/viewmenuitem/{id}', [MenuItemController::class, 'show']);
    Route::get('/menu/editmenuitem/{id}', [MenuItemController::class, 'edit']);
    Route::post('/menu/editmenuitem/{id}', [MenuItemController::class, 'update']);
    Route::post('/menu/viewmenuitem/{id}/delete', [MenuItemController::class, 'destroy']);

    Route::get('/menu/listcategory', [CategoryController::class, 'index']);
    Route::get('/menu/addcategory', [CategoryController::class, 'create']);
    Route::post('/menu/addcategory', [CategoryController::class, 'store']);
    Route::get('/menu/editcategory/{id}', [CategoryController::class, 'edit']);
    Route::post('/menu/editcategory/{id}', [CategoryController::class, 'update']);
    Route::post('/menu/editcategory/{id}/delete', [CategoryController::class, 'destroy']);

    Route::get('/menu/listmodifiers', [ModifierController::class, 'index']);
    Route::get('/menu/addmodifier', [ModifierController::class, 'create']);
    Route::post('/menu/addmodifier', [ModifierController::class, 'store']);
    Route::get('/menu/editmodifier/{id}', [ModifierController::class, 'edit']);
    Route::post('/menu/editmodifier/{id}', [ModifierController::class, 'update']);
    Route::post('/menu/editmodifier/{id}/delete', [ModifierController::class, 'destroy']);

    Route::get('/staff/listofstaffaccount', [StaffAccountController::class, 'index']);
    Route::get('/staff/addstaffaccount', [StaffAccountController::class, 'create']);
    Route::post('/staff/addstaffaccount', [StaffAccountController::class, 'store']);
    Route::get('/staff/editstaffaccount/{id}', [StaffAccountController::class, 'edit']);
    Route::post('/staff/editstaffaccount/{id}', [StaffAccountController::class, 'update']);
    Route::post('/staff/editstaffaccount/{id}/delete', [StaffAccountController::class, 'destroy']);

    Route::get('/inventory/listinventory', [IngredientController::class, 'index']);
    Route::get('/inventory/addingredient', [IngredientController::class, 'create']);
    Route::post('/inventory/addingredient', [IngredientController::class, 'store']);
    Route::get('/inventory/editingredient/{id}', [IngredientController::class, 'edit']);
    Route::post('/inventory/editingredient/{id}', [IngredientController::class, 'update']);
    Route::post('/inventory/editingredient/{id}/delete', [IngredientController::class, 'destroy']);

    Route::get('/prediction/demandprediction', [DemandPredictionController::class, 'index']);
    Route::post('/prediction/demandprediction/generate', [DemandPredictionController::class, 'generate']);
});

