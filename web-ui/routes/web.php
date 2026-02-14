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
Route::patch('/stations/{id}/toggle-enabled', [StationController::class, 'toggleEnabled'])->name('stations.toggle-enabled');

// Device routes (RESTful resource)
Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
Route::get('/devices/create', [DeviceController::class, 'create'])->name('devices.create');
Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
Route::get('/devices/{id}', [DeviceController::class, 'show'])->name('devices.show');
Route::get('/devices/{id}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
Route::put('/devices/{id}', [DeviceController::class, 'update'])->name('devices.update');
Route::delete('/devices/{id}', [DeviceController::class, 'destroy'])->name('devices.destroy');

// Sensor Override routes
Route::put('/devices/{device}/sensors/{sensorKey}', [DeviceController::class, 'updateSensor'])
    ->name('devices.sensors.update');
Route::delete('/devices/{device}/sensors/{sensorKey}', [DeviceController::class, 'resetSensor'])
    ->name('devices.sensors.reset');

// Sensor Offline Toggle
Route::patch('/devices/{device}/toggle-offline', [DeviceController::class, 'toggleDeviceOffline'])
    ->name('devices.toggle-offline');
Route::patch('/devices/{device}/sensors/{sensorKey}/toggle-offline', [DeviceController::class, 'toggleSensorOffline'])
    ->name('devices.sensors.toggle-offline');

// Situation Management
Route::post('/devices/{device}/sensors/{sensorKey}/situations', [DeviceController::class, 'addSituation'])
    ->name('devices.sensors.situations.store');
Route::put('/devices/{device}/sensors/{sensorKey}/situations/{index}', [DeviceController::class, 'updateSituation'])
    ->name('devices.sensors.situations.update');
Route::delete('/devices/{device}/sensors/{sensorKey}/situations/{index}', [DeviceController::class, 'deleteSituation'])
    ->name('devices.sensors.situations.destroy');

// Template routes
Route::get('/templates', [DeviceTemplateController::class, 'index'])->name('templates.index');
Route::get('/templates/{id}', [DeviceTemplateController::class, 'show'])->name('templates.show');

// Deploy routes
Route::post('/deploy/export', [App\Http\Controllers\DeployController::class, 'export'])->name('deploy.export');
Route::post('/deploy', [App\Http\Controllers\DeployController::class, 'deploy'])->name('deploy.run');
Route::post('/deploy/reload', [App\Http\Controllers\DeployController::class, 'reloadNodeRed'])->name('deploy.reload');
