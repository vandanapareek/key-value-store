<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ObjectController;

Route::post('/object', [ObjectController::class, 'store']);
Route::get('/object/get_all_records', [ObjectController::class, 'getAllRecords']);
Route::get('/object/{key}', [ObjectController::class, 'show']);