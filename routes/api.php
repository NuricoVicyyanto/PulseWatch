<?php

use App\Http\Controllers\AgentApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:120,1', 'agent.auth'])
    ->prefix('agent')
    ->group(function (): void {
        Route::post('heartbeat', [AgentApiController::class, 'heartbeat'])->name('agent.heartbeat');
        Route::get('jobs', [AgentApiController::class, 'claim'])->name('agent.jobs');
        Route::post('jobs/{monitor}/result', [AgentApiController::class, 'result'])->name('agent.result');
    });
