<?php

use App\Http\Controllers\ApiAuthController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrintJobController;
use App\Http\Controllers\QrPaymentController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\WasteController;
use Illuminate\Support\Facades\Route;




Route::post('/login', [ApiAuthController::class, 'login']);
Route::post('/logout', [ApiAuthController::class, 'logout'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'user-status'])->group(function () {
    // Waiter (ordering) and Kitchen Staff (availability screen) both read the menu.
    Route::get('/menu-items', [MenuItemController::class, 'apiIndex'])->middleware('role:Waiter,KitchenStaff');

    // Only Kitchen Staff may toggle availability.
    Route::patch('/menu-items/{id}/toggle-availability', [MenuItemController::class, 'toggleAvailability'])->middleware('role:KitchenStaff');

    // Manage Order + Manage Payment and Billing — Waiter only.
    Route::middleware('role:Waiter')->group(function () {
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::post('/orders/{id}/items', [OrderController::class, 'addItem']);
        Route::patch('/orders/{id}/items/{itemId}', [OrderController::class, 'updateItem']);
        Route::delete('/orders/{id}/items/{itemId}', [OrderController::class, 'removeItem']);

        Route::get('/qr-payment', [QrPaymentController::class, 'apiShow']);

        Route::get('/orders/{id}/payment', [PaymentController::class, 'show']);
        Route::get('/orders/{id}/payments', [PaymentController::class, 'index']);
        Route::post('/orders/{id}/payments', [PaymentController::class, 'store']);

        Route::get('/orders/{id}/receipt', [ReceiptController::class, 'show']);
        Route::get('/orders/{id}/receipt/pdf', [ReceiptController::class, 'pdf']);
        Route::post('/orders/{id}/receipt/email', [ReceiptController::class, 'email']);

        Route::post('/print-jobs', [PrintJobController::class, 'store']);
    });

    // Manage Inventory and Waste Log — Kitchen Staff only.
    Route::middleware('role:KitchenStaff')->group(function () {
        Route::get('/ingredients', [StockController::class, 'index']);
        Route::post('/stock/opening', [StockController::class, 'saveOpening']);
        Route::post('/stock/restock', [StockController::class, 'logRestock']);
        Route::post('/stock/closing', [StockController::class, 'saveClosing']);
        Route::post('/waste', [WasteController::class, 'store']);

        Route::get('/print-jobs/pending', [PrintJobController::class, 'pending']);
        Route::post('/print-jobs/{id}/mark-printed', [PrintJobController::class, 'markPrinted']);
    });
});
