<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PaymentController;

Route::get('/', function () {
    return redirect()->route('appointments.index');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware(['auth'])->group(function () {
    
    Route::resource('services', ServiceController::class);
    Route::resource('appointments', AppointmentController::class);

    //payments
    Route::get('/payments', [PaymentController::class, 'index'])
    ->name('payments.index');

    Route::get('/payments/create', [PaymentController::class, 'create'])
    ->name('payments.create');

    Route::post('/payments', [PaymentController::class, 'store'])
    ->name('payments.store');

    Route::get('/payments/{payment}/edit', [PaymentController::class, 'edit'])
    ->name('payments.edit');

    Route::put('/payments/{payment}', [PaymentController::class, 'update'])
    ->name('payments.update');
});