@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $summary */
$acc = $summary['account'];
?>
<h4 class="fw-bold mb-4">Loyalty &amp; Rewards</h4>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="mx-stat-card">
      <div class="mx-stat-label">Available Points</div>
      <div class="mx-stat-value text-warning"><?= number_format((int) $acc['points_balance']) ?> pts</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="mx-stat-card">
      <div class="mx-stat-label">Lifetime Points</div>
      <div class="mx-stat-value"><?= number_format((int) $acc['lifetime_points']) ?> pts</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="mx-stat-card">
      <div class="mx-stat-label">Membership Tier</div>
      <div class="mx-stat-value text-uppercase"><?= e($acc['tier']) ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Redeemable Rewards</h6>
      <div class="d-grid gap-3">
        <?php foreach ($summary['rewards'] as $rw): ?>
          <div class="border rounded p-3 d-flex justify-content-between align-items-center gap-3">
            <div>
              <div class="fw-semibold"><?= e($rw['title']) ?></div>
              <div class="small text-muted"><?= e($rw['description']) ?></div>
              <span class="badge bg-warning-subtle text-warning-emphasis mt-1"><?= (int) $rw['points_cost'] ?> pts</span>
            </div>
            <form action="/buyer/loyalty/redeem" method="post">
              @csrf
              <input type="hidden" name="reward_id" value="<?= (int) $rw['id'] ?>">
              <button type="submit" class="btn btn-sm mx-btn-primary text-nowrap" <?= (int) $acc['points_balance'] < (int) $rw['points_cost'] ? 'disabled' : '' ?>>
                Redeem
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if ($summary['redemptions'] !== []): ?>
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">My Reward Vouchers</h6>
      <div class="table-responsive">
        <table class="table table-sm small mb-0">
          <thead><tr><th>Reward</th><th>Voucher Code</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($summary['redemptions'] as $red): ?>
              <tr>
                <td><?= e($red['title']) ?></td>
                <td class="font-mono fw-semibold"><?= e($red['voucher_code']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= e($red['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-6">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Points Ledger</h6>
      <div class="table-responsive">
        <table class="table table-sm align-middle small mb-0">
          <thead class="table-light"><tr><th>Date</th><th>Description</th><th class="text-end">Points</th></tr></thead>
          <tbody>
            <?php foreach ($summary['transactions'] as $tx): ?>
              <tr>
                <td class="text-muted"><?= format_date($tx['created_at'], 'M j, Y') ?></td>
                <td><?= e($tx['description']) ?></td>
                <td class="text-end fw-semibold <?= (int) $tx['points'] >= 0 ? 'text-success' : 'text-danger' ?>">
                  <?= (int) $tx['points'] >= 0 ? '+' : '' ?><?= (int) $tx['points'] ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>


@endsection
