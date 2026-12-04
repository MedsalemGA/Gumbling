<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventionController;
use App\Http\Controllers\CroupierTalkController;
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/croupier/talk', CroupierTalkController::class)->middleware('throttle:20,1');
Route::get('/inventions', [InventionController::class, 'index']);
Route::get('/inventions/{invention}', [InventionController::class, 'show']);
Route::post('/inventions/generate', [InventionController::class, 'generate']);
