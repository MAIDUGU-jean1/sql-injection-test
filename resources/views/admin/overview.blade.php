@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $summary */
$labels = array_map(static fn(array $r): string => (string) $r['day'], $summary['revenue_series']);
$values = array_map(static fn(array $r): float => (float) $r['total'], $summary['revenue_series']);
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Administrator Operations Dashboard</h4>
    <p class="text-muted small mb-0">Monitor marketplace health, seller approvals, revenue, and security events.</p>
  </div>
  <a href="/forensics" class="btn btn-sm mx-btn-primary">Open Forensics Center</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Total Users (Buyers / Sellers)</div><div class="mx-stat-value"><?= (int) $summary['total_users'] ?> <span class="fs-6 text-muted fw-normal">(<?= (int) $summary['total_buyers'] ?> / <?= (int) $summary['total_sellers'] ?>)</span></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Platform Revenue (Simulated)</div><div class="mx-stat-value"><?= format_money($summary['total_revenue']) ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Orders (Pending / Completed)</div><div class="mx-stat-value"><?= (int) $summary['total_orders'] ?> <span class="fs-6 text-muted fw-normal">(<?= (int) $summary['pending_orders'] ?> / <?= (int) $summary['completed_orders'] ?>)</span></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Unreviewed Security Events</div><div class="mx-stat-value text-danger"><?= (int) $summary['unreviewed_events'] ?></div></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-3">Platform Revenue (Simulated Transactions)</h6>
      <canvas id="adminRevenueChart" height="140"></canvas>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-3">Best-Performing Sellers</h6>
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Storefront</th><th>Revenue</th><th>Rating</th></tr></thead>
        <tbody>
          <?php foreach ($summary['top_sellers'] as $s): ?>
            <tr>
              <td class="fw-semibold"><?= e($s['store_name']) ?></td>
              <td><?= format_money($s['total_revenue']) ?></td>
              <td><?= number_format((float) $s['rating_avg'], 2) ?> ★</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Top-Selling Products</h6>
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Product</th><th>Seller</th><th>Sales</th></tr></thead>
        <tbody>
          <?php foreach ($summary['top_products'] as $p): ?>
            <tr><td><?= e($p['name']) ?></td><td><?= e($p['store_name']) ?></td><td class="fw-bold"><?= (int) $p['sales_count'] ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="mx-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Recent Security Events</h6>
        <a href="/forensics/events" class="small text-decoration-none">Investigate →</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm small mb-0">
          <thead class="table-light"><tr><th>Type</th><th>Severity</th><th>IP</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($summary['recent_events'] as $ev): ?>
              <tr>
                <td class="font-mono"><a href="/forensics/events/<?= (int) $ev['id'] ?>" class="text-decoration-none"><?= e($ev['event_type']) ?></a></td>
                <td><span class="badge bg-<?= in_array($ev['severity'], ['high', 'critical'], true) ? 'danger' : 'secondary' ?>"><?= e($ev['severity']) ?></span></td>
                <td class="font-mono"><?= e($ev['source_ip']) ?></td>
                <td><?= e($ev['investigation_status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('adminRevenueChart');
  if (ctx && typeof Chart !== 'undefined') {
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: <?= json_encode($labels ?: ['Today']) ?>,
        datasets: [{
          label: 'Revenue ($)',
          data: <?= json_encode($values ?: [0]) ?>,
          borderColor: '#101828',
          backgroundColor: 'rgba(249,115,22,0.12)',
          fill: true,
          tension: 0.3
        }]
      },
      options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
  }
});
</script>


@endsection
