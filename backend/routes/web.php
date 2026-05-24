<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'Mini Department Account Management System API',
        'status' => 'online',
    ]);
});
