<?php

use App\Http\Controllers\CoinController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PaymentMonthController;
use App\Http\Controllers\PaymentPeriodController;
use App\Http\Controllers\PaymentStateController;
use App\Http\Controllers\ServiceController;
//use Illuminate\Http\Request;
//use Illuminate\Support\Facades\Route;

/*Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');*/

use App\Http\Controllers\UserController;
use App\Http\Controllers\UserStateController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [UserController::class, 'register']);
Route::post('/login', [UserController::class, 'login']);
Route::get('/verify-email/{id}/{hash}', [UserController::class, 'verify'])->name('verification.verify');
Route::post('/forgot-password', [UserController::class, 'forgotPassword']);
Route::post('/reset-password', [UserController::class, 'newPassword']);

Route::apiResource('/payment-methods', PaymentMethodController::class);
Route::apiResource('/payment-states', PaymentStateController::class);
Route::apiResource('/payment-periods', PaymentPeriodController::class);
Route::apiResource('/payment-months', PaymentMonthController::class);

Route::apiResource('/coins', CoinController::class);
Route::apiResource('/services', ServiceController::class);
Route::apiResource('/user-states', UserStateController::class);

//Route::resource('/payment-months', PaymentMonthController::class);

Route::put('companies/payment-months/update', [CompanyController::class, 'updatePaymentMonth']);
Route::delete('/companies/{company}/{customer}', [CompanyController::class, 'deleteCustomer']);

Route::delete('/companies/{company}/{customer}/{service}/{month}/{year}', [CompanyController::class, 'destroyMonth']);
Route::delete('/companies/{company}/{customer}/{service}/{year}', [CompanyController::class, 'destroyAnnual']);


//Route::resource('/customers', CustomerController::class);
Route::apiResource('/companies', CompanyController::class);
Route::apiResource('/customers', CustomerController::class);

Route::post('/companies/create-customer', [CompanyController::class, 'createCustomer']);

Route::apiResource('/companies', CompanyController::class);
Route::post('/companies/customers', [CompanyController::class, 'newCustomer']);
Route::get('/companies/{company}/{customer}/{service}/{month}/{year}/payment-receipt', [CompanyController::class, 'exportReceipt']);
Route::get('/companies/{company}/{customer}/{service}/{startMonth}/{startYear}/{endMonth}/{endYear}/annual-payment-receipt', [CompanyController::class, 'exportAnnualPaymentReceipt']);

Route::get('/companies/{company}/{customer}/{service}/{month}/{year}/payment-receipt-image', [CompanyController::class, 'exportReceiptImage']);
Route::get('/companies/{company}/{customer}/{service}/{startMonth}/{startYear}/{endMonth}/{endYear}/annual-payment-receipt-image', [CompanyController::class, 'exportAnnualPaymentReceiptImage']);

Route::post('/companies/payment-months', [CompanyController::class, 'createPaymentMonth']);
Route::post('/companies/payment-months/annual', [CompanyController::class, 'createAnnualPayment']);







