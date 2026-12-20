<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\IoTController;

// Endpoints de dispositivos IoT (ESP32) protegidos por token y rate limit
Route::middleware(['iot.token', 'throttle:60,1'])->group(function () {
    Route::post('/alertas', [IoTController::class, 'recibirAlerta']);
    Route::get('/iot/estado/{pacienteId}', [IoTController::class, 'obtenerEstado']);
    Route::post('/iot/datos-sensores', [IoTController::class, 'recibirDatosSensores']);
});

// Endpoints de lectura y exportación para el Dashboard (requieren usuario autenticado)
Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('/ultimas-alertas', [IoTController::class, 'ultimasAlertas']);
    Route::get('/iot/resumen', [IoTController::class, 'resumenIoT']);
    Route::get('/iot/alertas-recientes', [IoTController::class, 'alertasRecientes']);
    Route::get('/iot/pacientes', [IoTController::class, 'pacientesConDispositivos']);
    Route::get('/iot/estadisticas-alertas', [IoTController::class, 'estadisticasAlertas']);
    Route::get('/iot/ubicaciones', [IoTController::class, 'ubicacionesPacientes']);
    Route::get('/iot/exportar-excel', [IoTController::class, 'exportarExcel']);
    Route::get('/iot/datos-sensores', [IoTController::class, 'datosSensores']);
    Route::get('/arduino/simular', [IoTController::class, 'simularArduino']);
    Route::get('/iot/datos-reales', [IoTController::class, 'datosReales']);
});