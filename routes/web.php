<?php

use App\Http\Controllers\Api\CashOperationController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DirectoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductPhotoController;
use App\Http\Controllers\Api\ReceiptController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WriteOffController;
use Illuminate\Support\Facades\Route;

// API лежит здесь, а не в routes/api.php, чтобы работала защита от запросов с чужих сайтов.
Route::prefix('api')->group(function () {
    // Вход и выход
    Route::get('/session', [SessionController::class, 'show']);
    Route::post('/session', [SessionController::class, 'store']);
    Route::delete('/session', [SessionController::class, 'destroy']);

    // Режим продаж: доступен всем, кто вошёл
    Route::middleware(['auth', 'role:superadmin,admin,seller'])->group(function () {
        Route::get('/products', [ProductController::class, 'index']);
        Route::get('/products/barcode/{barcode}', [ProductController::class, 'findByBarcode'])->where('barcode', '.*');
        Route::get('/products/{product}', [ProductController::class, 'show']);
        Route::get('/photos/{photo}', [ProductPhotoController::class, 'show'])->where('photo', '[A-Za-z0-9]+\.[a-z]+');
        Route::post('/sales', [SaleController::class, 'store']);

        // Данные магазина нужны, чтобы напечатать чек.
        Route::get('/settings', [SettingsController::class, 'show']);

        // Клиента выбирают или добавляют при продаже в долг.
        Route::get('/customers', [CustomerController::class, 'index']);
        Route::post('/customers', [CustomerController::class, 'store']);
    });

    // Разделы магазина: продавцу закрыты
    Route::middleware(['auth', 'role:superadmin,admin'])->group(function () {
        // Номенклатура и склад
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
        Route::post('/products/{product}/barcode', [ProductController::class, 'createBarcode']);
        Route::get('/products/{product}/movements', [ProductController::class, 'movements']);
        Route::post('/products/{product}/photo', [ProductPhotoController::class, 'store']);
        Route::delete('/products/{product}/photo', [ProductPhotoController::class, 'destroy']);

        // Бренды и категории
        Route::get('/directories/{directory}', [DirectoryController::class, 'index']);
        Route::post('/directories/{directory}', [DirectoryController::class, 'store']);
        Route::put('/directories/{directory}/{id}', [DirectoryController::class, 'update'])->whereNumber('id');
        Route::delete('/directories/{directory}/{id}', [DirectoryController::class, 'destroy'])->whereNumber('id');

        // История продаж
        Route::get('/sales', [SaleController::class, 'index']);
        Route::get('/sales/{sale}', [SaleController::class, 'show']);

        // Поступления
        Route::get('/receipts', [ReceiptController::class, 'index']);
        Route::post('/receipts', [ReceiptController::class, 'store']);
        Route::get('/receipts/{receipt}', [ReceiptController::class, 'show']);

        // scopeBindings: позиция должна принадлежать именно этому поступлению.
        Route::scopeBindings()->group(function () {
            Route::delete('/receipts/{receipt}/items/{item}', [ReceiptController::class, 'removeItem']);
            Route::post('/receipts/{receipt}/items/{item}/restore', [ReceiptController::class, 'restoreItem']);
        });

        // Списания
        Route::get('/write-offs', [WriteOffController::class, 'index']);
        Route::post('/write-offs', [WriteOffController::class, 'store']);
        Route::get('/write-offs/{writeOff}', [WriteOffController::class, 'show']);

        Route::scopeBindings()->group(function () {
            Route::delete('/write-offs/{writeOff}/items/{item}', [WriteOffController::class, 'removeItem']);
            Route::post('/write-offs/{writeOff}/items/{item}/restore', [WriteOffController::class, 'restoreItem']);
        });

        // Движение денег
        Route::get('/cash-balance', [CashOperationController::class, 'showBalance']);
        Route::get('/cash-operations', [CashOperationController::class, 'index']);
        Route::post('/cash-operations', [CashOperationController::class, 'store']);

        Route::put('/settings', [SettingsController::class, 'update']);

        // Долги клиентов
        Route::get('/customers/{customer}', [CustomerController::class, 'show']);
        Route::post('/customers/{customer}/debts', [CustomerController::class, 'addDebt']);
        Route::post('/customers/{customer}/payments', [CustomerController::class, 'acceptPayment']);
    });

    // Пользователи: только суперадмин
    Route::middleware(['auth', 'role:superadmin'])->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
    });
});

// Все остальные адреса открывают приложение Vue.
Route::view('/{path?}', 'app')->where('path', '^(?!api/).*$');
