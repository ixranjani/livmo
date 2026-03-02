<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ProviderController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\VisibilityController;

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


     Route::group(['prefix' => 'provider'], function () {  
        Route::get('/master', [ProviderController::class, 'master'])->name('provider_master');
         Route::get('/create', [ProviderController::class, 'create'])->name('provider_create');
        Route::post('/store', [ProviderController::class, 'store'])->name('provider_store');
        Route::get('/table', [ProviderController::class, 'table'])->name('provider_table');
        Route::post('/verification', [ProviderController::class, 'provider_verification'])->name('provider_verification');
    });

     Route::group(['prefix' => 'visibility'], function () {
        Route::get('/master', [VisibilityController::class, 'master'])->name('visibility_master');
        Route::get('/add', [VisibilityController::class, 'add'])->name('visibility_add');
        Route::post('/store', [VisibilityController::class, 'store'])->name('visibility_store');
        Route::get('/table', [VisibilityController::class, 'table'])->name('visibility_table');
        Route::post('/update_status', [VisibilityController::class, 'update_status'])->name('visibility_update_status');
        Route::post('/delete', [VisibilityController::class, 'delete'])->name('visibility_delete');
        Route::get('/edit/{id}', [VisibilityController::class, 'edit'])->name('visibility_edit');
        Route::put('/update/{id}', [VisibilityController::class, 'update'])->name('visibility_update');
    });



       Route::group(['prefix' => 'Appointments'], function () {
        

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
        Route::group(['prefix' => 'services'], function () {
            Route::get('/master', [SettingsController::class, 'services_master'])->name('services_master');
            Route::post('/store', [SettingsController::class, 'services_store'])->name('services_store');
            Route::post('/update', [SettingsController::class, 'services_update'])->name('services_update');
            Route::post('/delete', [SettingsController::class, 'services_delete'])->name('services_delete');
            Route::post('/update_status', [SettingsController::class, 'services_update_status'])->name('services_update_status');
        });
       
    });
});
