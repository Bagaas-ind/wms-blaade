<?php

use App\Http\Controllers\OutboundController;
use App\Http\Controllers\RackController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::get('/racks', [RackController::class, 'index']);
    Route::get('/outbound/{id}/picking-list', [OutboundController::class, 'generatePickingList'])
        ->whereNumber('id');
});
