@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $overview */
?>
<h4 class="fw-bold mb-4">Sales &amp; Product Performance Analytics</h4>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="mx-stat-card"><div class="mx-stat-label">Gross Sales (Simulated)</div><div class="mx-stat-value"><?= format_money($overview['revenue']) ?></div></div></div>
  <div class="col-md-4"><div class="mx-stat-card"><div class="mx-stat-label">Total Units Sold</div><div class="mx-stat-value"><?= (int) $overview['units_sold'] ?></div></div></div>
  <div class="col-md-4"><div class="mx-stat-card"><div class="mx-stat-label">Orders Fulfilled</div><div class="mx-stat-value"><?= (int) $overview['orders_count'] ?></div></div></div>
</div>
<div class="mx-card p-4">
  <h6 class="fw-bold mb-3">Top-Selling Storefront Products</h6>
  <table class="table table-sm small mb-0">
    <thead class="table-light"><tr><th>Product</th><th>Price</th><th>Stock</th><th>Sales</th><th>Rating</th></tr></thead>
    <tbody>
      <?php foreach ($overview['top_products'] as $tp): ?>
        <tr>
          <td class="fw-semibold"><?= e($tp['name']) ?></td>
          <td><?= format_money($tp['discount_price'] ?: $tp['price']) ?></td>
          <td><?= (int) $tp['quantity'] ?></td>
          <td class="fw-bold"><?= (int) $tp['sales_count'] ?></td>
          <td><?= number_format((float) $tp['rating_avg'], 2) ?> ★</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


@endsection
