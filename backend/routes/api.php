<?php

use App\Http\Controllers\Api\AccountController as Account;
use App\Http\Controllers\Api\CatalogController as Catalog;
use App\Http\Controllers\Api\OrderController as Orders;
use App\Http\Controllers\Api\PanditController as Pandit;
use App\Http\Controllers\Api\ServiceController as Service;
use Illuminate\Support\Facades\Route;

Route::post('webhooks/razorpay', [Orders::class, 'webhook']);

Route::middleware('throttle:api')->group(function () {
    Route::get('config', [Catalog::class, 'config']);
    Route::post('auth/otp/request', [Account::class, 'requestOtp']);
    Route::post('auth/otp/verify', [Account::class, 'verifyOtp']);

    Route::get('home', [Catalog::class, 'home']);
    Route::get('pujas', [Catalog::class, 'pujas']);
    Route::get('pujas/{slug}', [Catalog::class, 'puja']);
    Route::get('categories', [Catalog::class, 'categories']);
    Route::get('shelves', [Catalog::class, 'shelves']);
    Route::get('products', [Catalog::class, 'products']);
    Route::get('products/{id}', [Catalog::class, 'product']);
    Route::post('serviceability', [Catalog::class, 'serviceability']);
    Route::get('slots', [Catalog::class, 'slots']);
    Route::get('lists/{code}', [Catalog::class, 'sharedList']);
    Route::get('pandits', [Catalog::class, 'pandits']);
    Route::get('pandits/{id}', [Catalog::class, 'panditProfile']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [Account::class, 'logout']);
        Route::get('me', [Account::class, 'me']);
        Route::patch('me', [Account::class, 'update']);
        Route::delete('me', [Account::class, 'destroy']);
        Route::get('me/export', [Account::class, 'export']);
        Route::get('me/consents', [Account::class, 'consents']);
        Route::put('me/consents', [Account::class, 'setConsent']);
        Route::post('devices', [Account::class, 'registerDevice']);
        Route::get('notifications', [Account::class, 'notifications']);
        Route::post('notifications/read', [Account::class, 'readNotifications']);
        Route::get('addresses', [Account::class, 'addresses']);
        Route::post('addresses', [Account::class, 'saveAddress']);
        Route::patch('addresses/{id}', [Account::class, 'saveAddress']);
        Route::delete('addresses/{id}', [Account::class, 'deleteAddress']);

        Route::get('cart', [Orders::class, 'showCart']);
        Route::put('cart/items', [Orders::class, 'setItems']);
        Route::post('cart/kits', [Orders::class, 'addKit']);
        Route::post('cart/from-list', [Orders::class, 'fromList']);
        Route::post('cart/pandit', [Orders::class, 'setPandit']);
        Route::delete('cart/pandit', [Orders::class, 'removePandit']);
        Route::post('checkout/preview', [Orders::class, 'preview']);
        Route::post('orders', [Orders::class, 'place']);
        Route::get('orders', [Orders::class, 'index']);
        Route::get('orders/{id}', [Orders::class, 'show']);
        Route::post('orders/{id}/cancel', [Orders::class, 'cancel']);
        Route::post('orders/{id}/issues', [Orders::class, 'issue']);
        Route::get('orders/{id}/invoice', [Orders::class, 'invoice']);
        Route::post('orders/{id}/reorder', [Orders::class, 'reorder']);
        Route::post('payments/razorpay/verify', [Orders::class, 'verifyPayment']);
        Route::post('payments/test/pay', [Orders::class, 'testPay']);

        Route::get('uploads', [Service::class, 'uploads']);
        Route::post('uploads', [Service::class, 'storeUpload']);
        Route::get('uploads/{id}', [Service::class, 'showUpload']);
        Route::post('quotes/{id}/reject', [Service::class, 'rejectQuote']);
        Route::get('leads', [Service::class, 'leads']);
        Route::post('leads', [Service::class, 'storeLead']);
        Route::get('tickets', [Service::class, 'tickets']);
        Route::post('tickets', [Service::class, 'storeTicket']);
        Route::get('tickets/{id}', [Service::class, 'showTicket']);
        Route::post('tickets/{id}/messages', [Service::class, 'replyTicket']);

        Route::prefix('pandit')->group(function () {
            Route::post('register', [Pandit::class, 'register']);
            Route::patch('profile', [Pandit::class, 'update']);
            Route::post('photo', [Pandit::class, 'photo']);
            Route::post('kyc', [Pandit::class, 'kyc']);
            Route::patch('code', [Pandit::class, 'changeCode']);
            Route::get('dashboard', [Pandit::class, 'dashboard']);
            Route::get('templates', [Pandit::class, 'templates']);
            Route::get('lists', [Pandit::class, 'lists']);
            Route::post('lists', [Pandit::class, 'storeList']);
            Route::get('lists/{id}', [Pandit::class, 'showList']);
            Route::patch('lists/{id}', [Pandit::class, 'updateList']);
            Route::delete('lists/{id}', [Pandit::class, 'closeList']);
            Route::get('referrals', [Pandit::class, 'referrals']);
            Route::get('wallet', [Pandit::class, 'wallet']);
            Route::get('bookings', [Pandit::class, 'bookings']);
            Route::post('bookings/{id}/{answer}', [Pandit::class, 'answerBooking'])->whereIn('answer', ['accept', 'decline']);
        });
    });
});
