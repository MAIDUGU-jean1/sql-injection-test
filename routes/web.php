<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\MarketplaceController;
use App\Controllers\PublicController;
use App\Middleware\AuthMiddleware;

/** @var \App\Core\Router $router */

// Public Website & Storefront
$router->get('/', [PublicController::class, 'home']);
$router->get('/about', [PublicController::class, 'about']);
$router->get('/contact', [PublicController::class, 'contact']);
$router->post('/contact', [PublicController::class, 'submitContact']);
$router->get('/privacy', [PublicController::class, 'privacy']);
$router->get('/terms', [PublicController::class, 'terms']);
$router->post('/newsletter/subscribe', [PublicController::class, 'subscribeNewsletter']);

// Marketplace Catalog, Storefronts, Cart & Checkout
$router->get('/products', [MarketplaceController::class, 'catalog']);
$router->get('/products/{slug}', [MarketplaceController::class, 'productDetail']);
$router->post('/products/{slug}/review', [MarketplaceController::class, 'submitReview'], [AuthMiddleware::class]);
$router->get('/categories', [MarketplaceController::class, 'categories']);
$router->get('/store/{slug}', [MarketplaceController::class, 'storefront']);

$router->get('/cart', [MarketplaceController::class, 'cart']);
$router->post('/cart/add', [MarketplaceController::class, 'addToCart']);
$router->post('/cart/update', [MarketplaceController::class, 'updateCart']);
$router->post('/cart/remove', [MarketplaceController::class, 'removeFromCart']);

$router->get('/checkout', [MarketplaceController::class, 'showCheckout'], [AuthMiddleware::class]);
$router->post('/checkout', [MarketplaceController::class, 'placeOrder'], [AuthMiddleware::class]);

// Authentication
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'requestPasswordReset']);
$router->get('/reset-password', [AuthController::class, 'showResetPassword']);
$router->post('/reset-password', [AuthController::class, 'resetPassword']);
$router->get('/verify-email', [AuthController::class, 'verifyEmail']);

