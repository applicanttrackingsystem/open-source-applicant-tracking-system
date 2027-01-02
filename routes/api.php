<?php

use App\Http\Controllers\Api\InboundEmailController;
use App\Http\Controllers\Api\McpController;
use App\Http\Controllers\Api\RecordsController;
use App\Http\Middleware\AuthenticateApiToken;
use Illuminate\Support\Facades\Route;

// Inbound candidate-forwarding webhook: authenticated by its own shared secret, not an API token.
Route::post('/inbound/email', InboundEmailController::class)->middleware('throttle:120,1')->name('inbound.email');

Route::middleware(['throttle:120,1', AuthenticateApiToken::class])->group(function (): void {
    Route::post('/v1/candidates', [RecordsController::class, 'storeCandidate']);
    Route::post('/v1/matches', [RecordsController::class, 'storeMatch']);
    Route::get('/v1/{type}', [RecordsController::class, 'index'])->whereIn('type', ['candidates', 'jobs', 'clients', 'matches']);
    Route::get('/v1/{type}/{id}', [RecordsController::class, 'show'])->whereIn('type', ['candidates', 'jobs', 'clients', 'matches'])->whereNumber('id');
    Route::post('/mcp', McpController::class)->name('mcp');
});
