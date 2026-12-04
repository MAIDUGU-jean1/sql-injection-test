@extends('layouts.public')
@section('content')
<?php
/** @var array $categories */
?>
<h4 class="fw-bold mb-3">Marketplace Categories</h4>
<div class="row g-3">
  <?php foreach ($categories as $cat): ?>
    <div class="col-md-4">
      <a href="/products?category=<?= e($cat['slug']) ?>" class="mx-card p-4 d-block text-decoration-none text-dark h-100">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="text-warning"><i data-lucide="<?= e($cat['icon']) ?>" style="width:22px;height:22px;"></i></span>
          <span class="badge bg-light text-secondary border"><?= (int) $cat['product_count'] ?> products</span>
        </div>
        <h6 class="fw-bold mb-1"><?= e($cat['name']) ?></h6>
        <p class="small text-muted mb-0"><?= e($cat['description'] ?? '') ?></p>
      </a>
    </div>
  <?php endforeach; ?>
</div>


@endsection
