@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $tickets */
?>
<h4 class="fw-bold mb-3">Customer Support Tickets</h4>
<div class="mx-card p-3">
  <div class="table-responsive">
    <table class="table table-sm align-middle small mb-0">
      <thead class="table-light"><tr><th>Code</th><th>User</th><th>Subject</th><th>Priority</th><th>Status</th><th>Update / Reply</th></tr></thead>
      <tbody>
        <?php foreach ($tickets as $t): ?>
          <tr>
            <td class="font-mono fw-bold"><?= e($t['ticket_code']) ?></td>
            <td><?= e($t['user_name']) ?></td>
            <td>
              <div class="fw-semibold"><?= e($t['subject']) ?></div>
              <div class="text-muted"><?= e($t['description']) ?></div>
            </td>
            <td><span class="badge bg-light text-dark border"><?= e($t['priority']) ?></span></td>
            <td><span class="badge bg-secondary-subtle text-dark"><?= e($t['status']) ?></span></td>
            <td>
              <form action="/admin/tickets/<?= (int) $t['id'] ?>/update" method="post" class="d-flex gap-1">
                @csrf
                <select name="status" class="form-select form-select-sm" style="width:auto;">
                  <option value="open" <?= $t['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                  <option value="in_progress" <?= $t['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                  <option value="resolved" <?= $t['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                  <option value="closed" <?= $t['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                </select>
                <input type="text" name="reply" class="form-control form-control-sm" placeholder="Reply note...">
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
