<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\CartService;

/** @var \App\Models\User|null $currentUser @var bool $labEnabled */
$currentUser = $currentUser ?? null;
$cartCount = 0;
try {
    $cartCount = (new CartService(Database::marketplace()))->getCartSummary($currentUser?->id)['count'];
} catch (\Throwable) {
}
?>
<nav class="navbar navbar-expand-lg mx-navbar sticky-top py-2">
  <div class="container">
    <a class="mx-brand-mark me-4" href="/">
      <img src="/assets/images/brand/logo.svg" alt="MarketX" width="32" height="32">
      <span>MarketX</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mxTopNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mxTopNav">
      <form action="/products" method="get" class="d-flex flex-grow-1 mx-lg-3 my-2 my-lg-0" style="max-width:420px;">
        <div class="input-group input-group-sm">
          <input type="text" name="q" class="form-control" placeholder="Search keyboards, FIDO2 keys, network taps...">
          <button class="btn mx-btn-primary" type="submit">
            <i data-lucide="search" style="width:15px;height:15px;"></i>
          </button>
        </div>
      </form>

      <ul class="navbar-nav me-auto mb-2 mb-lg-0 small fw-medium">
        <li class="nav-item"><a class="nav-link" href="/products">Marketplace</a></li>
        <li class="nav-item"><a class="nav-link" href="/categories">Categories</a></li>
        <li class="nav-item"><a class="nav-link" href="/about">About</a></li>
        <li class="nav-item"><a class="nav-link" href="/contact">Contact</a></li>
        <?php if (!empty($labEnabled)): ?>
          <li class="nav-item"><a class="nav-link text-warning-emphasis fw-semibold" href="/lab">Security Lab</a></li>
        <?php endif; ?>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <a href="/cart" class="btn btn-sm btn-outline-secondary position-relative">
          <i data-lucide="shopping-cart" style="width:16px;height:16px;"></i>
          <span class="ms-1">Cart</span>
          <?php if ($cartCount > 0): ?>
            <span class="badge bg-warning text-dark ms-1"><?= $cartCount ?></span>
          <?php endif; ?>
        </a>

        <?php if ($currentUser !== null): ?>
          <a href="<?= e(role_dashboard_path($currentUser->roles)) ?>" class="btn btn-sm mx-btn-primary">
            Dashboard
          </a>
        <?php else: ?>
          <a href="/login" class="btn btn-sm btn-outline-dark">Sign In</a>
          <a href="/register" class="btn btn-sm mx-btn-accent">Get Started</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
