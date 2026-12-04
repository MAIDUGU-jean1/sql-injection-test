<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\SellerController;
use Illuminate\Support\Facades\Route;

// Buyer Dashboard
Route::middleware(['mx.auth', 'mx.role:buyer,seller,admin,super_admin'])->prefix('buyer')->group(function (): void {
    Route::get('/', [BuyerController::class, 'overview']);
    Route::get('/orders', [BuyerController::class, 'orders']);
    Route::get('/orders/{id}', [BuyerController::class, 'orderDetail']);
    Route::post('/orders/{id}/cancel', [BuyerController::class, 'cancelOrder']);
    Route::get('/wishlist', [BuyerController::class, 'wishlist']);
    Route::post('/wishlist/toggle', [BuyerController::class, 'toggleWishlist']);
    Route::get('/loyalty', [BuyerController::class, 'loyalty']);
    Route::post('/loyalty/redeem', [BuyerController::class, 'redeemReward']);
    Route::get('/referrals', [BuyerController::class, 'referrals']);
    Route::get('/reviews', [BuyerController::class, 'reviews']);
});

// Seller Studio Dashboard (strictly restricted to sellers)
Route::middleware(['mx.auth', 'mx.role:seller'])->prefix('seller')->group(function (): void {
    Route::get('/', [SellerController::class, 'overview']);
    Route::get('/products', [SellerController::class, 'products']);
    Route::get('/products/create', [SellerController::class, 'createProductForm']);
    Route::post('/products/create', [SellerController::class, 'storeProduct']);
    Route::get('/products/{id}/edit', [SellerController::class, 'editProductForm']);
    Route::post('/products/{id}/edit', [SellerController::class, 'updateProduct']);
    Route::post('/products/{id}/delete', [SellerController::class, 'deleteProduct']);
    Route::get('/inventory', [SellerController::class, 'inventory']);
    Route::get('/categories', [SellerController::class, 'categories']);
    Route::get('/orders', [SellerController::class, 'orders']);
    Route::get('/orders/{id}', [SellerController::class, 'orderDetail']);
    Route::post('/orders/{id}/status', [SellerController::class, 'updateOrderStatus']);
    Route::get('/customers', [SellerController::class, 'customers']);
    Route::get('/reviews', [SellerController::class, 'reviews']);
    Route::post('/reviews/{id}/respond', [SellerController::class, 'respondReview']);
    Route::get('/discounts', [SellerController::class, 'discounts']);
    Route::post('/discounts/create', [SellerController::class, 'createDiscount']);
    Route::get('/analytics', [SellerController::class, 'analytics']);
    Route::get('/storefront', [SellerController::class, 'storefrontSettings']);
    Route::post('/storefront', [SellerController::class, 'updateStorefrontSettings']);
});

// Shared Account, Messaging, Notifications & Support Tickets
Route::middleware(['mx.auth'])->group(function (): void {
    Route::get('/messages', [AccountController::class, 'messages']);
    Route::post('/messages/start', [AccountController::class, 'startConversation']);
    Route::post('/messages/send', [AccountController::class, 'sendMessage']);
    Route::get('/notifications', [AccountController::class, 'notifications']);
    Route::post('/notifications/read-all', [AccountController::class, 'markAllNotificationsRead']);
    Route::get('/account/profile', [AccountController::class, 'profile']);
    Route::post('/account/profile', [AccountController::class, 'updateProfile']);
    Route::post('/account/password', [AccountController::class, 'changePassword']);
    Route::get('/account/tickets', [AccountController::class, 'tickets']);
    Route::post('/account/tickets', [AccountController::class, 'createTicket']);
});
