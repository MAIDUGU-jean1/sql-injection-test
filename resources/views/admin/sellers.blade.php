@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $sellers */
?>
<h4 class="fw-bold mb-3">Seller Storefront Approvals</h4>
<div class="mx-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light"><tr><th>Storefront</th><th>Owner</th><th>Products</th><th>Revenue</th><th>Status</th><th class="text-end">Moderation</th></tr></thead>
      <tbody>
        <?php foreach ($sellers as $s): ?>
          <tr>
            <td class="fw-semibold"><?= e($s['store_name']) ?></td>
            <td><?= e($s['owner_name']) ?> (<?= e($s['owner_email']) ?>)</td>
            <td><?= (int) $s['product_count'] ?></td>
            <td><?= format_money($s['total_revenue']) ?></td>
            <td><span class="badge bg-<?= $s['approval_status'] === 'approved' ? 'success' : 'warning text-dark' ?>"><?= e($s['approval_status']) ?></span></td>
            <td class="text-end">
              <form action="/admin/sellers/<?= (int) $s['id'] ?>/approval" method="post" class="d-inline-flex gap-1">
                @csrf
                <select name="approval_status" class="form-select form-select-sm" style="width:auto;">
                  <option value="approved" <?= $s['approval_status'] === 'approved' ? 'selected' : '' ?>>Approve</option>
                  <option value="rejected" <?= $s['approval_status'] === 'rejected' ? 'selected' : '' ?>>Reject</option>
                  <option value="suspended" <?= $s['approval_status'] === 'suspended' ? 'selected' : '' ?>>Suspend</option>
                </select>
                <button type="submit" class="btn btn-sm mx-btn-primary">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


@endsection
