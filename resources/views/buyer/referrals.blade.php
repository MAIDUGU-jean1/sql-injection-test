@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $summary */
$ref = $summary['referral_code'];
$shareUrl = '/register?ref=' . urlencode($ref['code']);
?>
<h4 class="fw-bold mb-4">Referral Program</h4>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-2">Your Unique Referral Code</h6>
      <p class="small text-muted">Invite friends to register on MarketX. You earn <strong>250 points</strong> and they receive <strong>100 welcome points</strong>. Self-referrals and duplicate claims are blocked automatically.</p>
      <div class="input-group mb-3">
        <input type="text" class="form-control font-mono fw-bold" value="<?= e($ref['code']) ?>" readonly>
        <button type="button" class="btn mx-btn-primary" data-copy="<?= e($ref['code']) ?>">Copy Code</button>
      </div>
      <div class="small text-muted">Share link: <code><?= e($shareUrl) ?></code></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="mx-card p-4 h-100 d-flex flex-column justify-content-center">
      <div class="row text-center">
        <div class="col-6">
          <div class="mx-stat-label">Total Successful Referrals</div>
          <div class="mx-stat-value"><?= (int) $ref['uses_count'] ?></div>
        </div>
        <div class="col-6">
          <div class="mx-stat-label">Points Earned From Referrals</div>
          <div class="mx-stat-value text-success"><?= (int) $ref['uses_count'] * 250 ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="mx-card p-4">
  <h6 class="fw-bold mb-3">Referral History</h6>
  <?php if ($summary['referrals'] === []): ?>
    <p class="text-muted small mb-0">No invited users have registered with your code yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Invited User</th><th>Date</th><th>Status</th><th>Points Awarded</th></tr></thead>
        <tbody>
          <?php foreach ($summary['referrals'] as $row): ?>
            <tr>
              <td class="fw-medium"><?= e($row['referred_name']) ?></td>
              <td><?= format_date($row['created_at']) ?></td>
              <td><span class="badge bg-success-subtle text-success"><?= e($row['status']) ?></span></td>
              <td class="fw-semibold">+<?= (int) $row['points_awarded'] ?> pts</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>


@endsection
