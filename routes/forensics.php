<?php
declare(strict_types=1);

use App\Controllers\ForensicsController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

/** @var \App\Core\Router $router */

$forensicsMw = [AuthMiddleware::class, new RoleMiddleware(['admin', 'super_admin'])];

$router->get('/forensics', [ForensicsController::class, 'index'], $forensicsMw);
$router->get('/forensics/events', [ForensicsController::class, 'events'], $forensicsMw);
$router->get('/forensics/events/{id}', [ForensicsController::class, 'eventDetail'], $forensicsMw);
$router->post('/forensics/events/{id}/status', [ForensicsController::class, 'updateEventStatus'], $forensicsMw);

$router->get('/forensics/incidents', [ForensicsController::class, 'incidents'], $forensicsMw);
$router->post('/forensics/incidents/create', [ForensicsController::class, 'createIncident'], $forensicsMw);
$router->get('/forensics/incidents/{id}', [ForensicsController::class, 'incidentDetail'], $forensicsMw);
$router->post('/forensics/incidents/{id}/attach', [ForensicsController::class, 'attachEvidence'], $forensicsMw);
$router->post('/forensics/incidents/{id}/note', [ForensicsController::class, 'addNote'], $forensicsMw);
$router->post('/forensics/incidents/{id}/findings', [ForensicsController::class, 'updateFindings'], $forensicsMw);

$router->get('/forensics/exports', [ForensicsController::class, 'exports'], $forensicsMw);
$router->post('/forensics/export', [ForensicsController::class, 'createExport'], $forensicsMw);
$router->post('/forensics/exports/{id}/verify', [ForensicsController::class, 'verifyExport'], $forensicsMw);

