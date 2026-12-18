<?php


use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register']);

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login']);

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/welcome', function () {
    return view('welcome');
})->middleware('auth','role:admin')->name('welcome');

Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/messages', [ChatController::class, 'send'])->middleware('throttle:20,1')->name('chat.send');
    Route::delete('/chat/messages', [ChatController::class, 'clear'])->name('chat.clear');
    Route::post('/chat/conversations/select', [ChatController::class, 'select'])->name('chat.conversations.select');
});

Route::get('/admin/test', function () {
    return view('admin.test');
});
