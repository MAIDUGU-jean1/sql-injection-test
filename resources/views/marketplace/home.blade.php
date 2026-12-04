@extends('layouts.public')
@section('content')
<?php
/** @var array $categories @var array $featuredProducts @var array $trendingProducts @var array $recommendedProducts @var array $specialOffers @var array $popularSellers @var callable $renderPartial */
?>

<!-- Hero Section -->
<section class="mx-hero mb-5">
  <div class="row align-items-center g-4">
    <div class="col-lg-7">
      <span class="badge bg-warning text-dark mb-3">Multi-Vendor Commerce & AppSec Training</span>
      <h1 class="fw-bold mb-3" style="font-size:2.1rem;line-height:1.2;">
        Engineering-Grade Gear. Built-In Cybersecurity Laboratory.
      </h1>
      <p class="text-light opacity-75 mb-4">
        Discover precision developer hardware and security equipment from verified independent sellers—or step inside the isolated MarketX Security Lab & Forensics Center to master real-world AppSec.
      </p>
      <div class="d-flex flex-wrap gap-2">
        <a href="/products" class="btn mx-btn-accent px-4 py-2">Explore Marketplace</a>
        <a href="/lab" class="btn btn-outline-light px-4 py-2">Open Security Lab</a>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="bg-white bg-opacity-10 rounded-3 p-4 border border-white border-opacity-10">
        <div class="row g-3 text-center">
          <div class="col-6">
            <div class="fs-4 fw-bold text-white">2+</div>
            <div class="small text-light opacity-75">Verified Vendors</div>
          </div>
          <div class="col-6">
            <div class="fs-4 fw-bold text-warning">7</div>
            <div class="small text-light opacity-75">Isolated Lab Modules</div>
          </div>
          <div class="col-6">
            <div class="fs-4 fw-bold text-white">SHA-256</div>
            <div class="small text-light opacity-75">Evidence Integrity</div>
          </div>
          <div class="col-6">
            <div class="fs-4 fw-bold text-success">100%</div>
            <div class="small text-light opacity-75">Pure PHP 8.2+ & PDO</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Product Categories -->
<section class="mb-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Browse Categories</h5>
    <a href="/categories" class="small text-decoration-none fw-medium">View all categories →</a>
  </div>
  <div class="row g-3">
    <?php foreach ($categories as $cat): ?>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="/products?category=<?= e($cat['slug']) ?>" class="mx-card p-3 d-block text-decoration-none text-dark h-100">
          <div class="text-warning mb-2"><i data-lucide="<?= e($cat['icon']) ?>" style="width:20px;height:20px;"></i></div>
          <div class="fw-semibold small"><?= e($cat['name']) ?></div>
          <div class="text-muted" style="font-size:0.75rem;"><?= (int) $cat['product_count'] ?> items</div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Featured Products -->
<section class="mb-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Featured Products</h5>
    <a href="/products" class="small text-decoration-none fw-medium">Browse catalog →</a>
  </div>
  <div class="row g-3">
    <?php foreach ($featuredProducts as $product): ?>
      <div class="col-sm-6 col-lg-3"><?= view('components.product-card', ['product' => $product])->render() ?></div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Trending Products -->
<section class="mb-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Trending Now</h5>
    <a href="/products?sort=popular" class="small text-decoration-none fw-medium">See trending →</a>
  </div>
  <div class="row g-3">
    <?php foreach ($trendingProducts as $product): ?>
      <div class="col-sm-6 col-lg-3"><?= view('components.product-card', ['product' => $product])->render() ?></div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Special Offers -->
<?php if ($specialOffers !== []): ?>
<section class="mb-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Special Offers</h5>
    <a href="/products?on_sale=1" class="small text-decoration-none fw-medium">All deals →</a>
  </div>
  <div class="row g-3">
    <?php foreach ($specialOffers as $product): ?>
      <div class="col-sm-6 col-lg-3"><?= view('components.product-card', ['product' => $product])->render() ?></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Popular Sellers -->
<section class="mb-5">
  <h5 class="fw-bold mb-3">Popular Verified Sellers</h5>
  <div class="row g-3">
    <?php foreach ($popularSellers as $seller): ?>
      <div class="col-md-6 col-lg-3">
        <div class="mx-card p-3 h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <h6 class="fw-bold mb-0"><?= e($seller['store_name']) ?></h6>
            <span class="badge bg-success-subtle text-success"><?= number_format((float) $seller['rating_avg'], 1) ?> ★</span>
          </div>
          <p class="small text-muted mb-3"><?= e($seller['tagline'] ?: 'Verified MarketX merchant') ?></p>
          <div class="mt-auto d-flex justify-content-between align-items-center small">
            <span class="text-secondary"><?= (int) $seller['active_products'] ?> products</span>
            <a href="/store/<?= e($seller['store_slug']) ?>" class="fw-semibold text-decoration-none">Visit Store →</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Recommended Products -->
<section class="mb-5">
  <h5 class="fw-bold mb-3">Recommended For You</h5>
  <div class="row g-3">
    <?php foreach ($recommendedProducts as $product): ?>
      <div class="col-sm-6 col-lg-3"><?= view('components.product-card', ['product' => $product])->render() ?></div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Customer Testimonials -->
<section class="mb-4">
  <h5 class="fw-bold mb-3">Trusted by Builders & Security Learners</h5>
  <div class="row g-3">
    <div class="col-md-4">
      <div class="mx-card p-3 h-100">
        <div class="text-warning small mb-2">★★★★★</div>
        <p class="small text-secondary mb-2">"Picked up the Sentinel FIDO2 key pair and practiced SQLi & IDOR remediation inside the isolated lab the same evening."</p>
        <div class="small fw-semibold">Demo Buyer — Security Engineer</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="mx-card p-3 h-100">
        <div class="text-warning small mb-2">★★★★★</div>
        <p class="small text-secondary mb-2">"Seller Studio makes inventory movements, order fulfillment, and customer messaging straightforward and responsive."</p>
        <div class="small fw-semibold">Apex Engineering Supply — Seller</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="mx-card p-3 h-100">
        <div class="text-warning small mb-2">★★★★★</div>
        <p class="small text-secondary mb-2">"Having structured security_events and SHA-256 evidence exports bridges the gap between AppSec testing and DFIR."</p>
        <div class="small fw-semibold">Platform Admin — SOC Lead</div>
      </div>
    </div>
  </div>
</section>


@endsection
