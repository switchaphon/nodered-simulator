<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1;

Route::prefix('v1')->middleware('auth:sanctum')->as('api.v1.')->group(function () {
    Route::apiResource('stations', V1\StationController::class);
    Route::apiResource('devices', V1\DeviceController::class);
    Route::apiResource('templates', V1\DeviceTemplateController::class)->only(['index', 'show']);

    Route::post('deploy', [V1\DeployController::class, 'deploy']);
    Route::post('deploy/export', [V1\DeployController::class, 'export']);
});
