<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// Public Website & Storefront
Route::get('/', [PublicController::class, 'home']);
Route::get('/about', [PublicController::class, 'about']);
Route::get('/contact', [PublicController::class, 'contact']);
Route::post('/contact', [PublicController::class, 'submitContact']);
Route::get('/privacy', [PublicController::class, 'privacy']);
Route::get('/terms', [PublicController::class, 'terms']);
Route::post('/newsletter/subscribe', [PublicController::class, 'subscribeNewsletter']);

// Marketplace Catalog, Storefronts, Cart & Checkout
Route::get('/products', [MarketplaceController::class, 'catalog']);
Route::get('/products/{slug}', [MarketplaceController::class, 'productDetail']);
Route::post('/products/{slug}/review', [MarketplaceController::class, 'submitReview'])->middleware('mx.auth');
Route::get('/categories', [MarketplaceController::class, 'categories']);
Route::get('/store/{slug}', [MarketplaceController::class, 'storefront']);

Route::get('/cart', [MarketplaceController::class, 'cart']);
Route::post('/cart/add', [MarketplaceController::class, 'addToCart']);
Route::post('/cart/update', [MarketplaceController::class, 'updateCart']);
Route::post('/cart/remove', [MarketplaceController::class, 'removeFromCart']);

Route::get('/checkout', [MarketplaceController::class, 'showCheckout'])->middleware('mx.auth');
Route::post('/checkout', [MarketplaceController::class, 'placeOrder'])->middleware('mx.auth');

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('mx.auth');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword']);
Route::post('/forgot-password', [AuthController::class, 'requestPasswordReset']);
Route::get('/reset-password', [AuthController::class, 'showResetPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::get('/verify-email', [AuthController::class, 'verifyEmail']);

require __DIR__ . '/dashboard.php';
require __DIR__ . '/admin.php';
require __DIR__ . '/forensics.php';
require __DIR__ . '/lab.php';
