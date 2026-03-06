<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/js/tracker', function () {
    $manifest = Vite::asset('resources/js/cookie-tracker.js');

    return redirect($manifest);
})->name('tracking.script');
