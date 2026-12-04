@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $reviews */
?>
<h4 class="fw-bold mb-3">Review Moderation</h4>
<div class="mx-card p-3">
  <table class="table table-sm align-middle small mb-0">
    <thead class="table-light"><tr><th>Product</th><th>Buyer</th><th>Rating</th><th>Comment</th><th>Status</th><th class="text-end">Action</th></tr></thead>
    <tbody>
      <?php foreach ($reviews as $r): ?>
        <tr>
          <td class="fw-semibold"><?= e($r['product_name']) ?></td>
          <td><?= e($r['buyer_name']) ?></td>
          <td class="text-warning"><?= str_repeat('★', (int) $r['rating']) ?></td>
          <td><?= e($r['comment']) ?></td>
          <td><span class="badge bg-light text-dark border"><?= e($r['moderation_status']) ?></span></td>
          <td class="text-end">
            <form action="/admin/reviews/<?= (int) $r['id'] ?>/moderate" method="post" class="d-inline-flex gap-1">
              @csrf
              <select name="moderation_status" class="form-select form-select-sm" style="width:auto;">
                <option value="approved" <?= $r['moderation_status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="pending" <?= $r['moderation_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="rejected" <?= $r['moderation_status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
              </select>
              <button type="submit" class="btn btn-sm mx-btn-primary">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


@endsection
