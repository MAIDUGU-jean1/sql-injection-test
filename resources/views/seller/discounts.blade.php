@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $discounts */
?>
<h4 class="fw-bold mb-4">Promotional Discounts</h4>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Create Store Discount Code</h6>
      <form action="/seller/discounts/create" method="post" class="d-grid gap-3">
        @csrf
        <div><label class="form-label small fw-medium">Coupon Code</label><input type="text" name="code" class="form-control" required placeholder="SUMMER15"></div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small fw-medium">Type</label>
            <select name="discount_type" class="form-select"><option value="percentage">Percentage (%)</option><option value="fixed">Fixed ($)</option></select>
          </div>
          <div class="col-6"><label class="form-label small fw-medium">Value</label><input type="number" step="0.01" name="discount_value" class="form-control" required></div>
        </div>
        <div><label class="form-label small fw-medium">Minimum Order ($)</label><input type="number" step="0.01" name="min_order_amount" class="form-control" value="0"></div>
        <button type="submit" class="btn mx-btn-primary">Create Coupon</button>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Active Codes</h6>
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($discounts as $d): ?>
            <tr>
              <td class="font-mono fw-bold"><?= e($d['code']) ?></td>
              <td><?= e($d['discount_type']) ?></td>
              <td><?= e($d['discount_value']) ?></td>
              <td><?= format_money($d['min_order_amount']) ?></td>
              <td><span class="badge bg-success-subtle text-success"><?= $d['is_active'] ? 'Active' : 'Inactive' ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


@endsection
