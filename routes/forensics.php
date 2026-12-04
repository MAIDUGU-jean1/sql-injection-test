<?php

declare(strict_types=1);

use App\Http\Controllers\ForensicsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['mx.auth', 'mx.role:admin,super_admin'])->prefix('forensics')->group(function (): void {
    Route::get('/', [ForensicsController::class, 'index']);
    Route::get('/events', [ForensicsController::class, 'events']);
    Route::get('/events/{id}', [ForensicsController::class, 'eventDetail']);
    Route::post('/events/{id}/status', [ForensicsController::class, 'updateEventStatus']);

    Route::get('/incidents', [ForensicsController::class, 'incidents']);
    Route::post('/incidents/create', [ForensicsController::class, 'createIncident']);
    Route::get('/incidents/{id}', [ForensicsController::class, 'incidentDetail']);
    Route::post('/incidents/{id}/attach', [ForensicsController::class, 'attachEvidence']);
    Route::post('/incidents/{id}/note', [ForensicsController::class, 'addNote']);
    Route::post('/incidents/{id}/findings', [ForensicsController::class, 'updateFindings']);

    Route::get('/exports', [ForensicsController::class, 'exports']);
    Route::post('/export', [ForensicsController::class, 'createExport']);
    Route::post('/exports/{id}/verify', [ForensicsController::class, 'verifyExport']);
});
