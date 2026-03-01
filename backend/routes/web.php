<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;

// Serve the frontend SPA
Route::get('/{any?}', function () {
    $path = public_path('index.html');
    if (File::exists($path)) {
        return response(File::get($path), 200)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }
    return response()->json(['error' => 'Frontend not found'], 404);
})->where('any', '^(?!api).*$');
