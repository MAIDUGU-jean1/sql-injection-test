@extends('layouts.dashboard')
@section('content')
<?php
/** @var array|null $product @var array $categories */
$isEdit = $product !== null;
$action = $isEdit ? '/seller/products/' . (int) $product['id'] . '/edit' : '/seller/products/create';
?>
<h4 class="fw-bold mb-4"><?= $isEdit ? 'Edit Product' : 'Add New Product' ?></h4>
<div class="mx-card p-4">
  <form action="<?= e($action) ?>" method="post" enctype="multipart/form-data" class="row g-3">
    @csrf
    <div class="col-md-8">
      <label class="form-label small fw-medium">Product Name</label>
      <input type="text" name="name" class="form-control" required value="<?= e($product['name'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Category</label>
      <select name="category_id" class="form-select" required>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= ($product['category_id'] ?? 0) == $cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">SKU</label>
      <input type="text" name="sku" class="form-control" value="<?= e($product['sku'] ?? '') ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Price ($)</label>
      <input type="number" step="0.01" min="0.01" name="price" class="form-control" required value="<?= e($product['price'] ?? '') ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Discount Price ($ optional)</label>
      <input type="number" step="0.01" min="0.01" name="discount_price" class="form-control" value="<?= e($product['discount_price'] ?? '') ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Stock Quantity</label>
      <input type="number" min="0" name="quantity" class="form-control" required value="<?= e($product['quantity'] ?? 10) ?>">
    </div>
    <div class="col-md-8">
      <label class="form-label small fw-medium">Short Summary</label>
      <input type="text" name="short_description" class="form-control" value="<?= e($product['short_description'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Status</label>
      <select name="status" class="form-select">
        <option value="active" <?= ($product['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="draft" <?= ($product['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
        <?php if ($isEdit): ?>
          <option value="archived" <?= ($product['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
        <?php endif; ?>
      </select>
    </div>
    <div class="col-12">
      <label class="form-label small fw-medium">Full Description</label>
      <textarea name="description" rows="4" class="form-control" required><?= e($product['description'] ?? '') ?></textarea>
    </div>
    <div class="col-12">
      <label class="form-label small fw-medium">Product Image (JPEG/PNG/WebP, max 2 MB)</label>
      <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="col-12 d-flex gap-2">
      <button type="submit" class="btn mx-btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Product' ?></button>
      <a href="/seller/products" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>


@endsection
