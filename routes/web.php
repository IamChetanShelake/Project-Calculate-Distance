<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\DistanceController;

Route::get('/distance', [DistanceController::class, 'index'])->name('distance.index');
Route::post('/distance', [DistanceController::class, 'calculate'])->name('distance.calculate');
