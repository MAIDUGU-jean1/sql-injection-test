<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\SuperAdminController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

/** @var \App\Core\Router $router */

$adminMw = [AuthMiddleware::class, new RoleMiddleware(['admin', 'super_admin'])];
$superMw = [AuthMiddleware::class, new RoleMiddleware(['super_admin'])];

// Administrator Routes
$router->get('/admin', [AdminController::class, 'overview'], $adminMw);
$router->get('/admin/users', [AdminController::class, 'users'], $adminMw);
$router->post('/admin/users/{id}/status', [AdminController::class, 'updateUserStatus'], $adminMw);
$router->get('/admin/sellers', [AdminController::class, 'sellers'], $adminMw);
$router->post('/admin/sellers/{id}/approval', [AdminController::class, 'updateSellerApproval'], $adminMw);
$router->get('/admin/categories', [AdminController::class, 'categories'], $adminMw);
$router->post('/admin/categories/create', [AdminController::class, 'createCategory'], $adminMw);
$router->get('/admin/products', [AdminController::class, 'products'], $adminMw);
$router->post('/admin/products/{id}/moderate', [AdminController::class, 'moderateProduct'], $adminMw);
$router->get('/admin/orders', [AdminController::class, 'orders'], $adminMw);
$router->get('/admin/reviews', [AdminController::class, 'reviews'], $adminMw);
$router->post('/admin/reviews/{id}/moderate', [AdminController::class, 'moderateReview'], $adminMw);
$router->get('/admin/campaigns', [AdminController::class, 'campaigns'], $adminMw);
$router->post('/admin/campaigns/create', [AdminController::class, 'createCampaign'], $adminMw);
$router->get('/admin/tickets', [AdminController::class, 'tickets'], $adminMw);
$router->post('/admin/tickets/{id}/update', [AdminController::class, 'updateTicket'], $adminMw);
$router->get('/admin/reports', [AdminController::class, 'reports'], $adminMw);

// Super Administrator Routes (Owner-Only)
$router->get('/super-admin', [SuperAdminController::class, 'overview'], $superMw);
$router->get('/super-admin/admins', [SuperAdminController::class, 'admins'], $superMw);
$router->post('/super-admin/admins/create', [SuperAdminController::class, 'createAdmin'], $superMw);
$router->post('/super-admin/admins/{id}/status', [SuperAdminController::class, 'toggleAdminStatus'], $superMw);
$router->get('/super-admin/roles', [SuperAdminController::class, 'roles'], $superMw);
$router->post('/super-admin/roles/{id}/permissions', [SuperAdminController::class, 'syncRolePermissions'], $superMw);
$router->get('/super-admin/settings', [SuperAdminController::class, 'settings'], $superMw);
$router->post('/super-admin/settings', [SuperAdminController::class, 'updateSettings'], $superMw);
$router->get('/super-admin/security', [SuperAdminController::class, 'securityConfig'], $superMw);
$router->get('/super-admin/backups', [SuperAdminController::class, 'backups'], $superMw);
$router->post('/super-admin/backups/create', [SuperAdminController::class, 'createBackup'], $superMw);
$router->get('/super-admin/backups/{filename}/download', [SuperAdminController::class, 'downloadBackup'], $superMw);
$router->get('/super-admin/export-report', [SuperAdminController::class, 'exportSystemReport'], $superMw);

