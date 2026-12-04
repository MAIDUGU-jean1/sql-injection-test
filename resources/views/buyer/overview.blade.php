@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $overview @var \App\Models\User $currentUser */
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Welcome back, <?= e($currentUser->name) ?></h4>
    <p class="text-muted small mb-0">Track your orders, loyalty rewards, referrals, and messages.</p>
  </div>
  <a href="/products" class="btn btn-sm mx-btn-accent">Browse Marketplace</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="mx-stat-card">
      <div class="mx-stat-label">Total Orders</div>
      <div class="mx-stat-value"><?= (int) $overview['orders_count'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="mx-stat-card">
      <div class="mx-stat-label">Active / In-Transit</div>
      <div class="mx-stat-value"><?= (int) $overview['active_orders'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="mx-stat-card">
      <div class="mx-stat-label">Loyalty Points (<?= e(ucfirst($overview['loyalty_tier'])) ?>)</div>
      <div class="mx-stat-value text-warning"><?= number_format((int) $overview['points_balance']) ?> pts</div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="mx-stat-card">
      <div class="mx-stat-label">Total Simulated Spend</div>
      <div class="mx-stat-value"><?= format_money($overview['total_spent']) ?></div>
    </div>
  </div>
</div>

<div class="mx-card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0">Recent Orders</h6>
    <a href="/buyer/orders" class="small text-decoration-none">View all orders →</a>
  </div>
  <?php if ($overview['recent_orders'] === []): ?>
    <p class="text-muted small mb-0">You have not placed any orders yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle small mb-0">
        <thead class="table-light">
          <tr><th>Reference</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($overview['recent_orders'] as $ord): ?>
            <tr>
              <td class="fw-semibold font-mono"><?= e($ord['order_reference']) ?></td>
              <td><?= format_date($ord['created_at']) ?></td>
              <td><span class="badge bg-secondary-subtle text-dark text-uppercase"><?= e($ord['status']) ?></span></td>
              <td class="fw-semibold"><?= format_money($ord['total_amount']) ?></td>
              <td class="text-end"><a href="/buyer/orders/<?= (int) $ord['id'] ?>" class="btn btn-sm btn-outline-dark">Details</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>


@endsection
