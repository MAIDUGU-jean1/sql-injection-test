@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $products @var array $movements */
?>
<h4 class="fw-bold mb-4">Inventory &amp; Stock Ledger</h4>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="mx-card p-3">
      <h6 class="fw-bold mb-3">Current Stock Levels</h6>
      <table class="table table-sm small align-middle mb-0">
        <thead class="table-light"><tr><th>Product</th><th>Qty</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td><?= e($p['name']) ?></td>
              <td class="fw-bold <?= (int) $p['quantity'] < 5 ? 'text-danger' : '' ?>"><?= (int) $p['quantity'] ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($p['status']) ?></span></td>
              <td class="text-end"><a href="/seller/products/<?= (int) $p['id'] ?>/edit" class="btn btn-sm btn-outline-dark">Adjust</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="mx-card p-3">
      <h6 class="fw-bold mb-3">Recent Inventory Movements</h6>
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Product</th><th>Type</th><th>Delta</th><th>After</th></tr></thead>
        <tbody>
          <?php foreach ($movements as $m): ?>
            <tr>
              <td><?= e($m['product_name']) ?></td>
              <td><?= e($m['movement_type']) ?></td>
              <td class="<?= (int) $m['quantity_delta'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= (int) $m['quantity_delta'] ?></td>
              <td><?= (int) $m['quantity_after'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


@endsection
