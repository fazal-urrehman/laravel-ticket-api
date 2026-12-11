<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;
Route::prefix('v1')->group(function () {
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('register',[AuthController::class,'register']);
        Route::post('login',[AuthController::class,'login']);
    });
    Route::middleware(['auth:sanctum','throttle:60,1'])->group(function () {
        Route::post('logout',[AuthController::class,'logout']);
        Route::apiResource('tickets',TicketController::class);
    });
});
