<?php
declare(strict_types=1);

use App\Controllers\SecurityLabController;
use App\Middleware\AuthMiddleware;
use App\Middleware\EnvironmentMiddleware;

/** @var \App\Core\Router $router */

// All Security Laboratory routes are strictly gated by EnvironmentMiddleware + AuthMiddleware.
$labMw = [EnvironmentMiddleware::class, AuthMiddleware::class];

$router->get('/lab', [SecurityLabController::class, 'index'], $labMw);
$router->post('/lab/complete', [SecurityLabController::class, 'markComplete'], $labMw);

$router->get('/lab/sqli', [SecurityLabController::class, 'sqli'], $labMw);
$router->post('/lab/sqli', [SecurityLabController::class, 'sqli'], $labMw);

$router->get('/lab/xss', [SecurityLabController::class, 'xss'], $labMw);
$router->post('/lab/xss', [SecurityLabController::class, 'xss'], $labMw);

$router->get('/lab/csrf', [SecurityLabController::class, 'csrf'], $labMw);
$router->post('/lab/csrf', [SecurityLabController::class, 'csrf'], $labMw);
$router->post('/lab/csrf/vulnerable-submit', [SecurityLabController::class, 'csrfVulnerableSubmit'], $labMw);
$router->post('/lab/csrf/secure-submit', [SecurityLabController::class, 'csrfSecureSubmit'], $labMw);

$router->get('/lab/idor', [SecurityLabController::class, 'idor'], $labMw);
$router->post('/lab/idor', [SecurityLabController::class, 'idor'], $labMw);

$router->get('/lab/auth-session', [SecurityLabController::class, 'authSession'], $labMw);
$router->post('/lab/auth-session', [SecurityLabController::class, 'authSession'], $labMw);

$router->get('/lab/file-upload', [SecurityLabController::class, 'fileUpload'], $labMw);
$router->post('/lab/file-upload', [SecurityLabController::class, 'fileUpload'], $labMw);

$router->get('/lab/advanced', [SecurityLabController::class, 'advanced'], $labMw);
$router->post('/lab/advanced', [SecurityLabController::class, 'advanced'], $labMw);

