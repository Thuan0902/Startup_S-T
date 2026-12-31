<?php

use App\Http\Controllers\Api\PostingPaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/posting-plans', [PostingPaymentController::class, 'plans'])->name('api.posting-plans.index');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/posting-subscription', [PostingPaymentController::class, 'subscription'])->name('api.posting-subscription.show');
    Route::post('/payments/vietqr/orders', [PostingPaymentController::class, 'checkout'])->name('api.payments.vietqr.checkout');
    Route::post('/payments/{orderId}/submit-transfer', [PostingPaymentController::class, 'submitTransfer'])->name('api.payments.submit-transfer');
    Route::get('/payments/{order:order_id}', [PostingPaymentController::class, 'order'])->name('api.payments.show');
});
