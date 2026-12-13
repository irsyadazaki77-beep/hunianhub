<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TicketController;

Route::middleware('auth')->group(function () {

    Route::get(
        'tickets/{ticket}/photo',
        [TicketController::class, 'photo']
    )->name('tickets.photo');

    Route::resource(
        'tickets',
        TicketController::class
    );
});
