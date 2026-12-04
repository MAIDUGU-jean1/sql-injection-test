<?php

declare(strict_types=1);

use App\Http\Controllers\AdminController;
use App\Http\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Route;

// Administrator Routes
Route::middleware(['mx.auth', 'mx.role:admin,super_admin'])->prefix('admin')->group(function (): void {
    Route::get('/', [AdminController::class, 'overview']);
    Route::get('/users', [AdminController::class, 'users']);
    Route::post('/users/{id}/status', [AdminController::class, 'updateUserStatus']);
    Route::get('/sellers', [AdminController::class, 'sellers']);
    Route::post('/sellers/{id}/approval', [AdminController::class, 'updateSellerApproval']);
    Route::get('/categories', [AdminController::class, 'categories']);
    Route::post('/categories/create', [AdminController::class, 'createCategory']);
    Route::get('/products', [AdminController::class, 'products']);
    Route::post('/products/{id}/moderate', [AdminController::class, 'moderateProduct']);
    Route::get('/orders', [AdminController::class, 'orders']);
    Route::get('/reviews', [AdminController::class, 'reviews']);
    Route::post('/reviews/{id}/moderate', [AdminController::class, 'moderateReview']);
    Route::get('/campaigns', [AdminController::class, 'campaigns']);
    Route::post('/campaigns/create', [AdminController::class, 'createCampaign']);
    Route::get('/tickets', [AdminController::class, 'tickets']);
    Route::post('/tickets/{id}/update', [AdminController::class, 'updateTicket']);
    Route::get('/reports', [AdminController::class, 'reports']);
});

// Super Administrator Routes (Owner-Only)
Route::middleware(['mx.auth', 'mx.role:super_admin'])->prefix('super-admin')->group(function (): void {
    Route::get('/', [SuperAdminController::class, 'overview']);
    Route::get('/admins', [SuperAdminController::class, 'admins']);
    Route::post('/admins/create', [SuperAdminController::class, 'createAdmin']);
    Route::post('/admins/{id}/status', [SuperAdminController::class, 'toggleAdminStatus']);
    Route::get('/roles', [SuperAdminController::class, 'roles']);
    Route::post('/roles/{id}/permissions', [SuperAdminController::class, 'syncRolePermissions']);
    Route::get('/settings', [SuperAdminController::class, 'settings']);
    Route::post('/settings', [SuperAdminController::class, 'updateSettings']);
    Route::get('/security', [SuperAdminController::class, 'securityConfig']);
    Route::get('/backups', [SuperAdminController::class, 'backups']);
    Route::post('/backups/create', [SuperAdminController::class, 'createBackup']);
    Route::get('/backups/{filename}/download', [SuperAdminController::class, 'downloadBackup']);
    Route::get('/export-report', [SuperAdminController::class, 'exportSystemReport']);
});
