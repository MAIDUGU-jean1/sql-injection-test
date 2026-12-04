@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $items */
?>
<h4 class="fw-bold mb-3">My Wishlist</h4>
<?php if ($items === []): ?>
  <div class="mx-card p-5 text-center">
    <p class="text-muted mb-3">Your wishlist is empty.</p>
    <a href="/products" class="btn btn-sm mx-btn-primary">Discover Products</a>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($items as $item): ?>
      <div class="col-md-4">
        <div class="mx-card p-3 h-100 d-flex flex-column">
          <h6 class="fw-bold"><a href="/products/<?= e($item['slug']) ?>" class="text-dark text-decoration-none"><?= e($item['name']) ?></a></h6>
          <div class="small text-muted mb-2"><?= e($item['store_name']) ?></div>
          <div class="fw-bold mb-3"><?= format_money($item['discount_price'] ?: $item['price']) ?></div>
          <div class="mt-auto d-flex gap-2">
            <form action="/cart/add" method="post" class="flex-grow-1">
              @csrf
              <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
              <button type="submit" class="btn btn-sm mx-btn-primary w-100">Add to Cart</button>
            </form>
            <form action="/buyer/wishlist/toggle" method="post">
              @csrf
              <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>


@endsection
