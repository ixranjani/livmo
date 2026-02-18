<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\Api\FillController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\LoggingController;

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
Route::post('/login', [AuthController::class, 'login']);
Route::post('/customer/send-otp', [AuthController::class, 'customer_send_otp']);
Route::post('/customer/verify-otp', [AuthController::class, 'customer_verify_otp']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Dashboard
    Route::prefix('dashboard')->group(function () {
        Route::post('/stat', [DashboardController::class, 'dashboard']);
    });

    // Vehicle routes
    Route::prefix('vehicle')->group(function () {
        // Distributor vehicle routes
        Route::get('/', [VehicleController::class, 'index']);
        Route::post('/store', [VehicleController::class, 'store']);
        Route::get('/{id}', [VehicleController::class, 'details']);
        Route::post('/update', [VehicleController::class, 'update']);
        Route::post('/delete', [VehicleController::class, 'delete']);
        Route::post('/check_qr', [VehicleController::class, 'check_qr_code']);
        Route::post('/check_vehicle_no', [VehicleController::class, 'check_vehicle_no']);
        Route::post('/get_vehicle_by_number', [VehicleController::class, 'get_vehicle_by_number']);
        Route::get('/types/list', [VehicleController::class, 'vehicle_types']);
        Route::get('/qr/available', [VehicleController::class, 'available_qr_codes']);

        // Customer vehicle routes
        Route::get('/customer/list', [VehicleController::class, 'customer_vehicles']);
    });

    // Filling routes
    Route::prefix('filling')->group(function () {
        // Distributor filling routes
        Route::post('/scan_qr', [FillController::class, 'get_vehicle_by_qr']);
        Route::get('/', [FillController::class, 'index']);
        Route::post('/store', [FillController::class, 'store']);
        Route::get('/{id}', [FillController::class, 'details']);
        Route::post('/update', [FillController::class, 'update']);
        Route::post('/delete', [FillController::class, 'delete']);

        // Customer filling routes
        Route::post('/customer/vehicle_history', [FillController::class, 'customer_vehicle_history']);
    });

    // Employee routes
    Route::prefix('employee')->group(function () {
        Route::get('/', [EmployeeController::class, 'index']);
        Route::post('/store', [EmployeeController::class, 'store']);
        Route::get('/{id}', [EmployeeController::class, 'details']);
        Route::post('/update', [EmployeeController::class, 'update']);
        Route::post('/delete', [EmployeeController::class, 'delete']);
        Route::post('/update_status', [EmployeeController::class, 'update_status']);
        Route::post('/check_username', [EmployeeController::class, 'check_username']);
    });

    // Logging
    Route::prefix('logging')->group(function () {
        Route::post('/store', [LoggingController::class, 'store']);
    });
});
