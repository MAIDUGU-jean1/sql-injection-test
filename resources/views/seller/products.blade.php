@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $products @var string $search */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="fw-bold mb-0">My Products</h4>
  <div class="d-flex gap-2">
    <form action="/seller/products" method="get" class="d-flex gap-2">
      <input type="text" name="q" value="<?= e($search ?? '') ?>" class="form-control form-control-sm" placeholder="Filter by name or SKU...">
      <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
    <a href="/seller/products/create" class="btn btn-sm mx-btn-accent">+ New Product</a>
  </div>
</div>

<div class="mx-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light">
        <tr><th>SKU</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td class="font-mono"><?= e($p['sku'] ?? '—') ?></td>
            <td class="fw-semibold"><?= e($p['name']) ?></td>
            <td><?= e($p['category_name']) ?></td>
            <td><?= format_money($p['discount_price'] ?: $p['price']) ?></td>
            <td><?= (int) $p['quantity'] ?></td>
            <td><span class="badge bg-secondary-subtle text-dark"><?= e($p['status']) ?></span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                <a href="/seller/products/<?= (int) $p['id'] ?>/edit" class="btn btn-sm btn-outline-dark">Edit</a>
                <form action="/seller/products/<?= (int) $p['id'] ?>/delete" method="post" data-confirm="Remove or archive this product?">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


@endsection
