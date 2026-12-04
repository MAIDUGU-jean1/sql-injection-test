@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $orders */
?>
<h4 class="fw-bold mb-3">My Orders</h4>
<div class="mx-card p-3">
  <?php if ($orders === []): ?>
    <p class="text-muted small mb-0 p-3">No orders found. <a href="/products">Browse products</a>.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle small mb-0">
        <thead class="table-light">
          <tr><th>Order Ref</th><th>Date</th><th>Items</th><th>Payment</th><th>Status</th><th>Total</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $ord): ?>
            <tr>
              <td class="fw-semibold font-mono"><?= e($ord['order_reference']) ?></td>
              <td><?= format_date($ord['created_at']) ?></td>
              <td><?= (int) $ord['item_count'] ?> item(s)</td>
              <td><span class="badge bg-light text-dark border"><?= e($ord['payment_status']) ?></span></td>
              <td><span class="badge bg-primary-subtle text-primary text-uppercase"><?= e($ord['status']) ?></span></td>
              <td class="fw-semibold"><?= format_money($ord['total_amount']) ?></td>
              <td class="text-end"><a href="/buyer/orders/<?= (int) $ord['id'] ?>" class="btn btn-sm btn-outline-dark">Track / View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>


@endsection
