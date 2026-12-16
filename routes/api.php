<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth');

require __DIR__.'/appeals/api.php';

use App\Http\Controllers\Api\DebtController;

Route::middleware('auth')->group(function () {
    Route::apiResource('debts', DebtController::class);
});