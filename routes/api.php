<?php

use App\Http\Controllers\Api\V1\ScheduleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

require __DIR__.'/appeals/appeals-api.php';
