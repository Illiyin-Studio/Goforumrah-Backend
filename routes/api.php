<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\HotelBusinessController;
use App\Http\Controllers\CustomerController;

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

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });



Route::post('/admin/login', [AdminController::class, 'login'])->name('admin--login');

Route::post('/hotel-business/store', [HotelBusinessController::class, 'store'])->name('hotel-customer--store');
Route::post('/hotel-business/email-verification/resend', [HotelBusinessController::class, 'emailVerificationResend'])->name('hotel-customer--email-verification-resend');
Route::post('/hotel-business/email-verification/verify', [HotelBusinessController::class, 'emailVerificationVerify'])->name('hotel-customer--email-verification-verify');
Route::post('/hotel-business/forgot-password/request', [HotelBusinessController::class, 'forgotPasswordRequest'])->name('hotel-customer--forgot-password-request');
Route::post('/hotel-business/forgot-password/submit', [HotelBusinessController::class, 'forgotPasswordSubmit'])->name('hotel-customer--forgot-password-submit');

Route::post('/customer/store', [CustomerController::class, 'store'])->name('customer--store');
Route::post('/customer/email-verification/resend', [CustomerController::class, 'emailVerificationResend'])->name('customer--email-verification-resend');
Route::post('/customer/email-verification/verify', [CustomerController::class, 'emailVerificationVerify'])->name('customer--email-verification-verify');
Route::post('/customer/forgot-password/request', [CustomerController::class, 'forgotPasswordRequest'])->name('customer--forgot-password-request');
Route::post('/customer/forgot-password/submit', [CustomerController::class, 'forgotPasswordSubmit'])->name('customer--forgot-password-submit');
Route::post('/customer/phone-verification/resend', [CustomerController::class, 'phoneVerificationResend'])->name('customer--phone-verification-resend');
Route::post('/customer/phone-verification/verify', [CustomerController::class, 'phoneVerificationVerify'])->name('customer--phone-verification-verify');



///////////////////////////////////////////////////////////////////////////////////////////
// GROUP OF JWT TOKEN
///////////////////////////////////////////////////////////////////////////////////////////
Route::group(['middleware' => 'jwt.authentication'], function () {
    Route::post('/admin/store', [AdminController::class, 'store'])->name('admin--store');
    Route::post('/admin/send-email', [AdminController::class, 'sendEmail'])->name('admin--send-email');

});
///////////////////////////////////////////////////////////////////////////////////////////
// END GROUP OF JTW TOKEN
///////////////////////////////////////////////////////////////////////////////////////////