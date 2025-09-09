<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Texts routes
Route::resource('texts', App\Http\Controllers\BaseTextController::class)->only(['index', 'show']);
