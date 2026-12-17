<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth');

require __DIR__.'/journal-grades/journal-grades-api.php';
require __DIR__.'/appeals/api.php';

require __DIR__.'/journal/api.php';
