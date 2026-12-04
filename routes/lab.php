<?php

declare(strict_types=1);

use App\Http\Controllers\SecurityLabController;
use Illuminate\Support\Facades\Route;

// All Security Laboratory routes are strictly gated by EnvironmentMiddleware + MarketXAuthMiddleware.
Route::middleware(['mx.lab', 'mx.auth'])->prefix('lab')->group(function (): void {
    Route::get('/', [SecurityLabController::class, 'index']);
    Route::post('/complete', [SecurityLabController::class, 'markComplete']);

    Route::match(['get', 'post'], '/sqli', [SecurityLabController::class, 'sqli']);
    Route::match(['get', 'post'], '/xss', [SecurityLabController::class, 'xss']);
    Route::match(['get', 'post'], '/csrf', [SecurityLabController::class, 'csrf']);
    Route::post('/csrf/vulnerable-submit', [SecurityLabController::class, 'csrfVulnerableSubmit']);
    Route::post('/csrf/secure-submit', [SecurityLabController::class, 'csrfSecureSubmit']);
    Route::match(['get', 'post'], '/idor', [SecurityLabController::class, 'idor']);
    Route::match(['get', 'post'], '/auth-session', [SecurityLabController::class, 'authSession']);
    Route::match(['get', 'post'], '/file-upload', [SecurityLabController::class, 'fileUpload']);
    Route::match(['get', 'post'], '/advanced', [SecurityLabController::class, 'advanced']);
});
