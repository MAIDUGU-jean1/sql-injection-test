@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $products */
?>
<h4 class="fw-bold mb-3">Product Moderation</h4>
<div class="mx-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light"><tr><th>Product</th><th>Seller</th><th>Category</th><th>Price</th><th>Status</th><th>Featured</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td class="fw-semibold"><?= e($p['name']) ?></td>
            <td><?= e($p['store_name']) ?></td>
            <td><?= e($p['category_name']) ?></td>
            <td><?= format_money($p['price']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= e($p['status']) ?></span></td>
            <td><?= $p['is_featured'] ? 'Yes' : 'No' ?></td>
            <td class="text-end">
              <form action="/admin/products/<?= (int) $p['id'] ?>/moderate" method="post" class="d-inline-flex align-items-center gap-2">
                @csrf
                <select name="status" class="form-select form-select-sm" style="width:auto;">
                  <option value="active" <?= $p['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                  <option value="pending" <?= $p['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                  <option value="rejected" <?= $p['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                  <option value="archived" <?= $p['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
                <label class="small d-flex align-items-center gap-1"><input type="checkbox" name="is_featured" value="1" <?= $p['is_featured'] ? 'checked' : '' ?>> Feat</label>
                <button type="submit" class="btn btn-sm mx-btn-primary">Apply</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


@endsection
