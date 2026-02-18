<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\VehicleController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\MonthlypassController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware  Make something great!
|
*/

Route::get('/', function () {
    return view('auth/login');
});

Auth::routes();
Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'superadmin'])->group(function () {

    Route::get('home', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard/monthly_chart', [DashboardController::class, 'getMonthlyChartData'])->name('dashboard_monthly_chart');
    Route::get('/dashboard/daily_chart', [DashboardController::class, 'getDailyChartData'])->name('dashboard_daily_chart');

    Route::get('/users/role/index', [UsersController::class, 'role_index'])->name('role_index');
    Route::get('/users/role/add', [UsersController::class, 'role_add'])->name('role_add');
    Route::post('/users/role/store', [UsersController::class, 'role_store'])->name('role_store');
    Route::get('/users/role/edit/{id}', [UsersController::class, 'role_edit'])->name('role_edit');
    Route::put('/users/role/update/{id}', [UsersController::class, 'role_update'])->name('role_update');
    Route::post('/users/role/details', [UsersController::class, 'get_role_details'])->name('get_role_details');

    Route::get('/users/user/add', [UsersController::class, 'add'])->name('users_user_add');
    Route::post('/user/user/store', [UsersController::class, 'user_store'])->name('user_store');
    Route::put('/users/user/update/{id}', [UsersController::class, 'update'])->name('user_update');
    Route::get('/users/user_edit/{id}', [UsersController::class, 'edit'])->name('user_edit');
    Route::get('/users/user/master', [UsersController::class, 'index'])->name('users_user_master');
    Route::post('/users/user/details', [UsersController::class, 'get_user_details'])->name('get_user_details');
    Route::post('/users/user/delete', [UsersController::class, 'delete_user'])->name('delete_user');
    Route::get('/get-role-permissions/{roleId}', [UsersController::class, 'getRolePermissions'])->name('get.role.permissions');

    Route::group(['prefix' => 'vehicle'], function () {
        Route::get('/master', [VehicleController::class, 'master'])->name('vehicle_master');
        Route::get('/table', [VehicleController::class, 'table'])->name('vehicle_table');
        Route::post('/details', [VehicleController::class, 'details'])->name('vehicle_details');
        Route::post('/delete', [VehicleController::class, 'delete'])->name('vehicle_delete');
        Route::post('/update',[VehicleController::class, 'update'])->name('vehicle_update');
        Route::post('/update_status', [VehicleController::class, 'update_status'])->name('vehicle_update_status');
    });

       Route::group(['prefix' => 'monthlypass'], function () {
        Route::get('/master', [MonthlypassController::class, 'master'])->name('monthlypass_master');
        Route::get('/table', [MonthlypassController::class, 'table'])->name('monthlypass_table');
        Route::post('/details', [MonthlypassController::class, 'details'])->name('monthlypass_details');
        Route::post('/delete', [MonthlypassController::class, 'delete'])->name('monthlypass_delete');
        Route::post('/update',[MonthlyPassController::class, 'update'])->name('monthlypass_update');
        Route::post('/update_status', [MonthlypassController::class, 'update_status'])->name('monthlypass_update_status');
        Route::get('/vehicle_details', [MonthlypassController::class, 'vehicle_details'])->name('get_vehicle_details');

    });

    Route::group(['prefix' => 'report'], function () {
                Route::group(['prefix' => 'collection'], function () {

            Route::get('/master', [ReportController::class, 'collection_report_master'])->name('collection_report_master');
            Route::get('/table', [ReportController::class, 'collection_report_table'])->name('collection_report_table');
            Route::post('/details', [ReportController::class, 'collection_report_details'])->name('collection_report_details');
            Route::get('/search-vehicles', [ReportController::class, 'search_vehicles'])->name('search_vehicles');
            Route::post('/export', [ReportController::class, 'export_collection_report'])->name('export_collection_report');
        
 });
        
    });

    Route::group(['prefix' => 'settings'], function () {
        Route::group(['prefix' => 'vehicle_type'], function () {
            Route::get('/master', [SettingsController::class, 'vehicle_type_master'])->name('vehicle_type_master');
            Route::post('/store', [SettingsController::class, 'vehicle_type_store'])->name('vehicle_type_store');
            Route::post('/update', [SettingsController::class, 'vehicle_type_update'])->name('vehicle_type_update');
            Route::post('/delete', [SettingsController::class, 'vehicle_type_delete'])->name('vehicle_type_delete');
            Route::post('/update_status', [SettingsController::class, 'vehicle_type_update_status'])->name('vehicle_type_update_status');
        });
    });
});
