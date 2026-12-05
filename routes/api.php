<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\PassengerController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::controller(UserController::class)->group(function () {
    Route::get('users', 'userLists');
    Route::post('user/register', 'userRegister');
    Route::patch('user/patch/{id}', 'userPatch');
});

Route::controller(PassengerController::class)->group(function () {
    Route::get('passengers', 'passengersList');
    Route::post('passenger/register', 'register');
    Route::put('/passenger/{id}', 'passengerPatch');
    Route::delete('/passenger/{id}', 'destroy');
});

Route::controller(DriverController::class)->group(function () {
    Route::get('drivers', 'driversList');
    Route::post('driver/register', 'register');
    Route::patch('driver/{id}', 'driverPatch');
    Route::delete('driver/{id}', 'destroy');
});

Route::controller(AuthController::class)->group(function () {
    Route::post('auth/signIn', 'authLogin');
    Route::post('auth/signOut', 'signOut');
});

/**Route::middleware('auth:sanctum')->group(function () {
    //Route::resource('products', ProductController::class);
});**/
