<?php

use App\Http\Controllers\Api\V1\ScheduleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Bells\Api\BellApiController;
use App\Http\Controllers\Api\DebtController;

/*
|--------------------------------------------------------------------------
| Schedule JSON API
|--------------------------------------------------------------------------
| These routes intentionally use the existing web session and CSRF protection.
| They are for authenticated clients on the same site, not bearer-token clients.
*/
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['web', 'auth'])
    ->group(function () {
        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');

        Route::prefix('schedule')
            ->name('schedule.')
            ->middleware('role:study_office,admin')
            ->group(function () {
                Route::get('/directory', [ScheduleController::class, 'directory'])->name('directory');
                Route::get('/lessons', [ScheduleController::class, 'lessons'])->name('lessons.index');
                Route::post('/lessons', [ScheduleController::class, 'store'])->name('lessons.store');
                Route::get('/lessons/{lesson}', [ScheduleController::class, 'show'])->name('lessons.show');
                Route::put('/lessons/{lesson}', [ScheduleController::class, 'update'])->name('lessons.update');
                Route::patch('/lessons/{lesson}', [ScheduleController::class, 'update'])->name('lessons.patch');
                Route::delete('/lessons/{lesson}', [ScheduleController::class, 'destroy'])->name('lessons.destroy');
                Route::post('/rooms/assign', [ScheduleController::class, 'assignRooms'])->name('rooms.assign');
                Route::post('/import', [ScheduleController::class, 'import'])->name('import');
            });
    });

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

