@extends('layouts.public')
@section('content')
<?php
/** @var array $store @var array $products @var callable $renderPartial */
?>
<div class="mx-card p-4 mb-4">
  <div class="row align-items-center g-3">
    <div class="col-md-8">
      <span class="badge bg-success-subtle text-success mb-2">Verified Storefront</span>
      <h3 class="fw-bold mb-1"><?= e($store['store_name']) ?></h3>
      <p class="text-muted mb-2"><?= e($store['tagline'] ?? '') ?></p>
      <p class="small text-secondary mb-0"><?= e($store['description'] ?? '') ?></p>
    </div>
    <div class="col-md-4 text-md-end small text-muted">
      <div>Store Rating: <strong class="text-dark"><?= number_format((float) $store['rating_avg'], 2) ?> ★</strong></div>
      <div>Business Email: <?= e($store['business_email'] ?? 'N/A') ?></div>
      <div>Location: <?= e($store['business_address'] ?? 'Online') ?></div>
    </div>
  </div>
</div>

<h5 class="fw-bold mb-3">Storefront Catalog</h5>
<div class="row g-3">
  <?php foreach ($products as $product): ?>
    <div class="col-sm-6 col-lg-3"><?= view('components.product-card', ['product' => $product])->render() ?></div>
  <?php endforeach; ?>
</div>


@endsection
