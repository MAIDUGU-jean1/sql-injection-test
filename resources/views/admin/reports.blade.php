@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $summary @var array $auditLogs */
?>
<h4 class="fw-bold mb-4">Platform Reports &amp; Application Audit Logs</h4>
<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="mx-stat-card"><div class="mx-stat-label">Total Referrals</div><div class="mx-stat-value"><?= (int) $summary['total_referrals'] ?></div></div></div>
  <div class="col-md-3"><div class="mx-stat-card"><div class="mx-stat-label">Active Products</div><div class="mx-stat-value"><?= (int) $summary['total_products'] ?></div></div></div>
  <div class="col-md-3"><div class="mx-stat-card"><div class="mx-stat-label">Pending Sellers</div><div class="mx-stat-value"><?= (int) $summary['pending_sellers'] ?></div></div></div>
  <div class="col-md-3"><div class="mx-stat-card"><div class="mx-stat-label">Open Support Tickets</div><div class="mx-stat-value"><?= (int) $summary['open_tickets'] ?></div></div></div>
</div>

<div class="mx-card p-4">
  <h6 class="fw-bold mb-3">Application Audit Trail</h6>
  <div class="table-responsive">
    <table class="table table-sm small mb-0">
      <thead class="table-light"><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Entity</th><th>IP Address</th><th>Metadata</th></tr></thead>
      <tbody>
        <?php foreach ($auditLogs as $al): ?>
          <tr>
            <td><?= format_date($al['created_at']) ?></td>
            <td><?= e($al['user_name'] ?? 'System') ?></td>
            <td class="font-mono fw-semibold"><?= e($al['action']) ?></td>
            <td><?= e($al['entity_type']) ?> #<?= e($al['entity_id'] ?? '') ?></td>
            <td class="font-mono"><?= e($al['ip_address']) ?></td>
            <td class="font-mono text-muted"><?= e($al['metadata_json'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


@endsection
