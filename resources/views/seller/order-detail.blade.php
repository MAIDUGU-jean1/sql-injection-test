@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $order */
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1 font-mono"><?= e($order['order_reference']) ?></h4>
    <div class="small text-muted">Buyer: <?= e($order['buyer_name']) ?> (<?= e($order['buyer_email']) ?>)</div>
  </div>
  <span class="badge bg-dark fs-6 text-uppercase"><?= e($order['status']) ?></span>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Storefront Items in This Order</h6>
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Line Total</th></tr></thead>
        <tbody>
          <?php foreach ($order['items'] as $it): ?>
            <tr>
              <td><?= e($it['product_name_snapshot']) ?></td>
              <td><?= (int) $it['quantity'] ?></td>
              <td><?= format_money($it['unit_price']) ?></td>
              <td class="fw-semibold"><?= format_money($it['line_total']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-2">Shipping Address</h6>
      <p class="small text-muted mb-0"><?= e($order['shipping_snapshot']) ?></p>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Update Fulfillment Status</h6>
      <form action="/seller/orders/<?= (int) $order['id'] ?>/status" method="post" class="d-grid gap-3">
        @csrf
        <select name="status" class="form-select">
          <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
          <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
          <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
        </select>
        <input type="text" name="note" class="form-control form-control-sm" placeholder="Tracking or fulfillment note...">
        <button type="submit" class="btn mx-btn-primary">Update Status</button>
      </form>
    </div>
  </div>
</div>


@endsection
