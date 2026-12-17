<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Bells\Api\BellApiController;
use App\Http\Controllers\Api\DebtController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('bells/templates', [BellApiController::class, 'templates']);
    Route::get('bells/changes', [BellApiController::class, 'changes']);
    Route::get('bells/notifications', [BellApiController::class, 'notifications'])
        ->middleware('role:curator');

    Route::apiResource('debts', DebtController::class)->names('api.debts');
});

require __DIR__.'/appeals/api.php';
require __DIR__.'/requests-api.php';

require __DIR__.'/journal/api.php';

require __DIR__.'/examSchedule/api.php';
require __DIR__.'/journal-grades/api.php';

