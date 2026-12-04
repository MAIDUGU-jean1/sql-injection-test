@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $notifications */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Notifications</h4>
  <form action="/notifications/read-all" method="post">
    @csrf
    <button type="submit" class="btn btn-sm btn-outline-secondary">Mark All as Read</button>
  </form>
</div>

<div class="mx-card p-3">
  <?php if ($notifications === []): ?>
    <p class="text-muted small mb-0 p-3">No notifications yet.</p>
  <?php else: ?>
    <div class="list-group list-group-flush">
      <?php foreach ($notifications as $n): ?>
        <div class="list-group-item d-flex justify-content-between align-items-start <?= !$n['is_read'] ? 'bg-light' : '' ?>">
          <div>
            <div class="fw-semibold small"><?= e($n['title']) ?> <?php if (!$n['is_read']): ?><span class="badge bg-warning text-dark ms-1">New</span><?php endif; ?></div>
            <div class="small text-muted"><?= e($n['message']) ?></div>
            <div class="text-secondary" style="font-size:0.75rem;"><?= format_date($n['created_at']) ?></div>
          </div>
          <?php if (!empty($n['link_url'])): ?>
            <a href="<?= e($n['link_url']) ?>" class="btn btn-sm btn-outline-dark">Open</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>


@endsection
