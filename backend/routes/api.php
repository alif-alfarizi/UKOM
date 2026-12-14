<?php

use App\Http\Controllers\Api\AddressApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CartApiController;
use App\Http\Controllers\Api\CategoryApiController;
use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\Api\PaymentApiController;
use App\Http\Controllers\Api\PasswordResetApiController;
use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\Api\ReviewApiController;
use App\Http\Controllers\Api\ShippingApiController;
use App\Http\Controllers\Api\TurnstileConfigController;
use App\Http\Controllers\Api\WishlistApiController;
use Illuminate\Support\Facades\Route;

// ── Auth Public ──────────────────────────────────────────────
Route::post('/register', [AuthApiController::class, 'register'])->middleware('throttle:5,1');
Route::post('/register/verify', [AuthApiController::class, 'verifyRegistrationOtp'])->middleware('throttle:10,1');
Route::post('/register/resend-otp', [AuthApiController::class, 'resendRegistrationOtp'])->middleware('throttle:5,1');
Route::post('/password/forgot', [PasswordResetApiController::class, 'sendCode'])->middleware('throttle:5,1');
Route::post('/password/reset', [PasswordResetApiController::class, 'reset'])->middleware('throttle:10,1');
Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:10,1');
Route::post('/login/google', [AuthApiController::class, 'googleLogin'])->middleware('throttle:10,1');
Route::get('/captcha/config', [TurnstileConfigController::class, 'show']);

// ── Products Public ──────────────────────────────────────────
Route::get('/products', [ProductApiController::class, 'index']);
Route::get('/products/featured', [ProductApiController::class, 'featured']);
Route::get('/products/new-arrivals', [ProductApiController::class, 'newArrivals']);
Route::get('/products/on-sale', [ProductApiController::class, 'onSale']);
Route::get('/products/search/{query}', [ProductApiController::class, 'search']);
Route::get('/products/category/{id}', [ProductApiController::class, 'byCategory']);
Route::get('/products/{id}', [ProductApiController::class, 'show']);

// ── Categories Public ────────────────────────────────────────
Route::get('/categories', [CategoryApiController::class, 'index']);
Route::get('/categories/{id}', [CategoryApiController::class, 'show']);

// ── Shipping Public / Calculator ──────────────────────────────
Route::get('/shipping/rates', [ShippingApiController::class, 'rates']);
Route::post('/shipping/calculate', [ShippingApiController::class, 'calculate']);

// ── Reviews Public ───────────────────────────────────────────
Route::get('/review/product/{productId}', [ReviewApiController::class, 'productReviews']);

// ── Webhook Midtrans (publik, tanpa auth — dikecualikan dari CSRF via api.php) ──
Route::post('/midtrans/notification', [MidtransWebhookController::class, 'handle']);
Route::post('/midtrans/webhook', [MidtransWebhookController::class, 'handle']);

// ── Authenticated Routes (Customer & Admin via Sanctum) ──────
Route::middleware('auth:sanctum')->group(function () {
    // Auth & Profile
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/me', [AuthApiController::class, 'me']);
    Route::get('/profile', [AuthApiController::class, 'getProfile']);
    Route::put('/profile', [AuthApiController::class, 'updateProfile']);
    Route::put('/profile/password', [AuthApiController::class, 'changePassword']);

    // Cart
    Route::get('/cart', [CartApiController::class, 'index']);
    Route::post('/cart', [CartApiController::class, 'store']);
    Route::put('/cart/{id}', [CartApiController::class, 'update']);
    Route::delete('/cart/{id}', [CartApiController::class, 'destroy']);
    Route::delete('/cart', [CartApiController::class, 'clear']);

    // Addresses
    Route::get('/addresses', [AddressApiController::class, 'index']);
    Route::post('/addresses', [AddressApiController::class, 'store']);
    Route::put('/addresses/{id}', [AddressApiController::class, 'update']);
    Route::delete('/addresses/{id}', [AddressApiController::class, 'destroy']);
    Route::put('/addresses/{id}/default', [AddressApiController::class, 'setDefault']);

    // Orders (dukung path /order maupun /orders)
    Route::post('/orders', [OrderApiController::class, 'store']);
    Route::get('/orders', [OrderApiController::class, 'history']);
    Route::get('/orders/{id}', [OrderApiController::class, 'show']);
    Route::put('/orders/{id}/cancel', [OrderApiController::class, 'cancel']);

    Route::post('/order', [OrderApiController::class, 'store']);
    Route::get('/order/history', [OrderApiController::class, 'history']);
    Route::get('/order/{id}', [OrderApiController::class, 'show']);
    Route::put('/order/{id}/cancel', [OrderApiController::class, 'cancel']);

    // Payment (Midtrans Snap)
    Route::post('/orders/{order}/payment', [PaymentApiController::class, 'createPayment']);
    Route::get('/orders/{order}/payment/status', [PaymentApiController::class, 'checkStatus']);
    Route::post('/orders/{order}/payment/status', [PaymentApiController::class, 'checkStatus']);

    // Wishlist
    Route::get('/wishlist', [WishlistApiController::class, 'index']);
    Route::post('/wishlist/toggle', [WishlistApiController::class, 'toggle']);
    Route::delete('/wishlist/{productId}', [WishlistApiController::class, 'destroy']);

    // Review Submit
    Route::post('/review', [ReviewApiController::class, 'store']);
});
