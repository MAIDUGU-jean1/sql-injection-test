@extends('layouts.public')
@section('content')
<?php
/** @var array $catalog @var array $categories @var array $filters @var callable $renderPartial */
?>
<div class="row g-4">
  <div class="col-lg-3">
    <div class="mx-card p-3">
      <h6 class="fw-bold mb-3">Filter Products</h6>
      <form action="/products" method="get" class="d-grid gap-3">
        <div>
          <label class="form-label small fw-medium">Search</label>
          <input type="text" name="q" class="form-control form-control-sm" value="<?= e($filters['q'] ?? '') ?>" placeholder="Keywords...">
        </div>
        <div>
          <label class="form-label small fw-medium">Category</label>
          <select name="category" class="form-select form-select-sm">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat['slug']) ?>" <?= ($filters['category'] ?? '') === $cat['slug'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small fw-medium">Min $</label>
            <input type="number" step="0.01" name="min_price" class="form-control form-control-sm" value="<?= e($filters['min_price'] ?? '') ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Max $</label>
            <input type="number" step="0.01" name="max_price" class="form-control form-control-sm" value="<?= e($filters['max_price'] ?? '') ?>">
          </div>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="on_sale" value="1" id="onSaleChk" <?= !empty($filters['on_sale']) ? 'checked' : '' ?>>
          <label class="form-check-label small" for="onSaleChk">On Sale Only</label>
        </div>
        <div>
          <label class="form-label small fw-medium">Sort By</label>
          <select name="sort" class="form-select form-select-sm">
            <option value="popular" <?= ($filters['sort'] ?? '') === 'popular' ? 'selected' : '' ?>>Featured & Popular</option>
            <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="rating" <?= ($filters['sort'] ?? '') === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
            <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
          </select>
        </div>
        <button type="submit" class="btn btn-sm mx-btn-primary">Apply Filters</button>
        <a href="/products" class="btn btn-sm btn-outline-secondary">Reset</a>
      </form>
    </div>
  </div>

  <div class="col-lg-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="fw-bold mb-0">Marketplace Catalog</h5>
      <span class="small text-muted"><?= (int) $catalog['total'] ?> product(s) found</span>
    </div>

    <?php if ($catalog['items'] === []): ?>
      <div class="mx-card p-5 text-center">
        <p class="text-muted mb-2">No products match your search criteria.</p>
        <a href="/products" class="btn btn-sm mx-btn-primary">View All Products</a>
      </div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($catalog['items'] as $product): ?>
          <div class="col-sm-6 col-md-4"><?= view('components.product-card', ['product' => $product])->render() ?></div>
        <?php endforeach; ?>
      </div>
      <?= view('components.pagination', [
          'total' => $catalog['total'],
          'page' => $catalog['page'],
          'perPage' => $catalog['perPage'],
          'baseUrl' => '/products?q=' . urlencode((string) ($filters['q'] ?? '')) . '&category=' . urlencode((string) ($filters['category'] ?? '')) . '&sort=' . urlencode((string) ($filters['sort'] ?? 'popular')),
      ])->render() ?>
    <?php endif; ?>
  </div>
</div>


@endsection
