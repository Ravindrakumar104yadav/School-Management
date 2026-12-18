<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:api', 'active'])->group(function () {
    Route::get('/users/count', [AuthController::class, 'userCount'])->middleware('can:users.view');
    Route::post('/users/file', [AuthController::class, 'uploadFile'])->middleware('can:users.update');
    Route::post('/logout', [AuthController::class,'logout']);
});
