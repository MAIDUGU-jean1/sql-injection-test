<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\BuyerController;
use App\Controllers\SellerController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

/** @var \App\Core\Router $router */

$buyerMw = [AuthMiddleware::class, new RoleMiddleware(['buyer', 'seller', 'admin', 'super_admin'])];
$sellerMw = [AuthMiddleware::class, new RoleMiddleware(['seller'])];
$authMw = [AuthMiddleware::class];

// Buyer Dashboard
$router->get('/buyer', [BuyerController::class, 'overview'], $buyerMw);
$router->get('/buyer/orders', [BuyerController::class, 'orders'], $buyerMw);
$router->get('/buyer/orders/{id}', [BuyerController::class, 'orderDetail'], $buyerMw);
$router->post('/buyer/orders/{id}/cancel', [BuyerController::class, 'cancelOrder'], $buyerMw);
$router->get('/buyer/wishlist', [BuyerController::class, 'wishlist'], $buyerMw);
$router->post('/buyer/wishlist/toggle', [BuyerController::class, 'toggleWishlist'], $buyerMw);
$router->get('/buyer/loyalty', [BuyerController::class, 'loyalty'], $buyerMw);
$router->post('/buyer/loyalty/redeem', [BuyerController::class, 'redeemReward'], $buyerMw);
$router->get('/buyer/referrals', [BuyerController::class, 'referrals'], $buyerMw);
$router->get('/buyer/reviews', [BuyerController::class, 'reviews'], $buyerMw);

// Seller Studio Dashboard (strictly restricted to sellers)
$router->get('/seller', [SellerController::class, 'overview'], $sellerMw);
$router->get('/seller/products', [SellerController::class, 'products'], $sellerMw);
$router->get('/seller/products/create', [SellerController::class, 'createProductForm'], $sellerMw);
$router->post('/seller/products/create', [SellerController::class, 'storeProduct'], $sellerMw);
$router->get('/seller/products/{id}/edit', [SellerController::class, 'editProductForm'], $sellerMw);
$router->post('/seller/products/{id}/edit', [SellerController::class, 'updateProduct'], $sellerMw);
$router->post('/seller/products/{id}/delete', [SellerController::class, 'deleteProduct'], $sellerMw);
$router->get('/seller/inventory', [SellerController::class, 'inventory'], $sellerMw);
$router->get('/seller/categories', [SellerController::class, 'categories'], $sellerMw);
$router->get('/seller/orders', [SellerController::class, 'orders'], $sellerMw);
$router->get('/seller/orders/{id}', [SellerController::class, 'orderDetail'], $sellerMw);
$router->post('/seller/orders/{id}/status', [SellerController::class, 'updateOrderStatus'], $sellerMw);
$router->get('/seller/customers', [SellerController::class, 'customers'], $sellerMw);
$router->get('/seller/reviews', [SellerController::class, 'reviews'], $sellerMw);
$router->post('/seller/reviews/{id}/respond', [SellerController::class, 'respondReview'], $sellerMw);
$router->get('/seller/discounts', [SellerController::class, 'discounts'], $sellerMw);
$router->post('/seller/discounts/create', [SellerController::class, 'createDiscount'], $sellerMw);
$router->get('/seller/analytics', [SellerController::class, 'analytics'], $sellerMw);
$router->get('/seller/storefront', [SellerController::class, 'storefrontSettings'], $sellerMw);
$router->post('/seller/storefront', [SellerController::class, 'updateStorefrontSettings'], $sellerMw);

// Shared Account, Messaging, Notifications & Support Tickets
$router->get('/messages', [AccountController::class, 'messages'], $authMw);
$router->post('/messages/start', [AccountController::class, 'startConversation'], $authMw);
$router->post('/messages/send', [AccountController::class, 'sendMessage'], $authMw);
$router->get('/notifications', [AccountController::class, 'notifications'], $authMw);
$router->post('/notifications/read-all', [AccountController::class, 'markAllNotificationsRead'], $authMw);
$router->get('/account/profile', [AccountController::class, 'profile'], $authMw);
$router->post('/account/profile', [AccountController::class, 'updateProfile'], $authMw);
$router->post('/account/password', [AccountController::class, 'changePassword'], $authMw);
$router->get('/account/tickets', [AccountController::class, 'tickets'], $authMw);
$router->post('/account/tickets', [AccountController::class, 'createTicket'], $authMw);

