@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $overview @var array $recentOrders @var \App\Models\User $currentUser */
$labels = array_map(static fn(array $r): string => (string) $r['day'], $overview['revenue_series']);
$values = array_map(static fn(array $r): float => (float) $r['total'], $overview['revenue_series']);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1"><?= e($currentUser->storeName ?? 'Seller Studio') ?></h4>
    <p class="text-muted small mb-0">
      Storefront status:
      <span class="badge bg-<?= $currentUser->sellerApprovalStatus === 'approved' ? 'success' : 'warning text-dark' ?>">
        <?= e(ucfirst((string) ($currentUser->sellerApprovalStatus ?? 'pending'))) ?>
      </span>
    </p>
  </div>
  <a href="/seller/products/create" class="btn btn-sm mx-btn-accent">+ Add Product</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Storefront Revenue</div><div class="mx-stat-value"><?= format_money($overview['revenue']) ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Orders Received</div><div class="mx-stat-value"><?= (int) $overview['orders_count'] ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Pending Fulfillment</div><div class="mx-stat-value text-warning"><?= (int) $overview['pending_fulfillment'] ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Active Products</div><div class="mx-stat-value"><?= (int) $overview['active_products'] ?></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-3">Revenue Trend (Simulated)</h6>
      <canvas id="sellerRevenueChart" height="140"></canvas>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="mx-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Recent Incoming Orders</h6>
        <a href="/seller/orders" class="small text-decoration-none">View all →</a>
      </div>
      <?php if ($recentOrders === []): ?>
        <p class="text-muted small mb-0">No orders yet.</p>
      <?php else: ?>
        <div class="list-group list-group-flush small">
          <?php foreach ($recentOrders as $o): ?>
            <a href="/seller/orders/<?= (int) $o['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-0">
              <div>
                <div class="fw-semibold font-mono"><?= e($o['order_reference']) ?></div>
                <div class="text-muted"><?= e($o['buyer_name']) ?></div>
              </div>
              <div class="text-end">
                <div class="fw-semibold"><?= format_money($o['seller_subtotal']) ?></div>
                <span class="badge bg-light text-dark border"><?= e($o['status']) ?></span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('sellerRevenueChart');
  if (ctx && typeof Chart !== 'undefined') {
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($labels ?: ['Today']) ?>,
        datasets: [{
          label: 'Revenue ($)',
          data: <?= json_encode($values ?: [0]) ?>,
          backgroundColor: '#F97316',
          borderRadius: 6
        }]
      },
      options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
  }
});
</script>


@endsection
