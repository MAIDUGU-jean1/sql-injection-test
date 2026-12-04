@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $tickets */
?>
<h4 class="fw-bold mb-4">Support Tickets</h4>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Open a New Ticket</h6>
      <form action="/account/tickets" method="post" class="d-grid gap-3">
        @csrf
        <div>
          <label class="form-label small fw-medium">Subject</label>
          <input type="text" name="subject" class="form-control" required>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small fw-medium">Category</label>
            <select name="category" class="form-select form-select-sm">
              <option value="order_issue">Order Issue</option>
              <option value="account">Account</option>
              <option value="seller_support">Seller Support</option>
              <option value="technical">Technical</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Priority</label>
            <select name="priority" class="form-select form-select-sm">
              <option value="low">Low</option>
              <option value="medium" selected>Medium</option>
              <option value="high">High</option>
            </select>
          </div>
        </div>
        <div>
          <label class="form-label small fw-medium">Description</label>
          <textarea name="description" rows="4" class="form-control" required></textarea>
        </div>
        <button type="submit" class="btn mx-btn-primary">Submit Ticket</button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">My Tickets</h6>
      <?php if ($tickets === []): ?>
        <p class="text-muted small mb-0">No support tickets submitted.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm small align-middle mb-0">
            <thead class="table-light"><tr><th>Code</th><th>Subject</th><th>Priority</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($tickets as $t): ?>
                <tr>
                  <td class="font-mono fw-semibold"><?= e($t['ticket_code']) ?></td>
                  <td><?= e($t['subject']) ?></td>
                  <td><?= e($t['priority']) ?></td>
                  <td><span class="badge bg-secondary-subtle text-dark"><?= e($t['status']) ?></span></td>
                  <td><?= format_date($t['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>


@endsection
