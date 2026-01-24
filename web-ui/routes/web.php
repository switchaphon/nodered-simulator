<?php

use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceTemplateController;
use App\Http\Controllers\StationController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// Redirect root to stations list
Route::get('/', function () {
    return redirect('/stations');
});

// Global search route
Route::get('/api/search', [SearchController::class, 'search'])->name('api.search');

// Station routes (RESTful resource)
Route::get('/stations', [StationController::class, 'index'])->name('stations.index');
Route::get('/stations/create', [StationController::class, 'create'])->name('stations.create');
Route::post('/stations', [StationController::class, 'store'])->name('stations.store');
Route::get('/stations/{id}', [StationController::class, 'show'])->name('stations.show');
Route::get('/stations/{id}/edit', [StationController::class, 'edit'])->name('stations.edit');
Route::put('/stations/{id}', [StationController::class, 'update'])->name('stations.update');
Route::delete('/stations/{id}', [StationController::class, 'destroy'])->name('stations.destroy');

// Device routes (RESTful resource)
Route::get('/devices/create', [DeviceController::class, 'create'])->name('devices.create');
Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
Route::get('/devices/{id}', [DeviceController::class, 'show'])->name('devices.show');
Route::get('/devices/{id}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
Route::put('/devices/{id}', [DeviceController::class, 'update'])->name('devices.update');
Route::delete('/devices/{id}', [DeviceController::class, 'destroy'])->name('devices.destroy');

// Template routes
Route::get('/templates', [DeviceTemplateController::class, 'index'])->name('templates.index');
Route::get('/templates/{id}', [DeviceTemplateController::class, 'show'])->name('templates.show');

// Deploy routes
Route::post('/deploy/export', [App\Http\Controllers\DeployController::class, 'export'])->name('deploy.export');
Route::post('/deploy', [App\Http\Controllers\DeployController::class, 'deploy'])->name('deploy.run');
Route::post('/deploy/reload', [App\Http\Controllers\DeployController::class, 'reloadNodeRed'])->name('deploy.reload');
