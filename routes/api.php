<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\Auth\AuthController;
//use App\Http\Controllers\Api\DashboardController;
// use App\Http\Controllers\Api\VehicleController;
// use App\Http\Controllers\Api\FillController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\LoggingController;

use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\VisibilityController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
// No token is need
 Route::prefix('register')->group(function () {
   // Registration
    Route::post('/quickregister', [RegistrationController::class, 'quickRegister']);
    Route::post('/full-registration', [RegistrationController::class, 'fullRegistration']);
    Route::post('/verify-otp', [RegistrationController::class, 'verifyOtp']);
    // Login

    Route::get('/services', [ServiceController::class, 'services']);
    Route::get('/service-modes', [ServiceController::class, 'serviceModes']);

    });
    
    Route::get('/visibilityprogramlist', [VisibilityController::class, 'visibilityprogramlist']);

     Route::post('/login', [AuthController::class, 'login']);
     Route::post('/provider/loginverifyOtp', [AuthController::class, 'loginverifyOtp']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Logging
    Route::prefix('logging')->group(function () {
        Route::post('/store', [LoggingController::class, 'store']);
    });
});

   

