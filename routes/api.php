<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request ) {
    return ->user();
})->middleware('auth');

require __DIR__.'/appeals/appeals-api.php';
require __DIR__.'/requests-api.php';
