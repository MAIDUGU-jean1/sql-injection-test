@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $reviews */
?>
<h4 class="fw-bold mb-3">My Product Reviews</h4>
<div class="mx-card p-4">
  <?php if ($reviews === []): ?>
    <p class="text-muted small mb-0">You have not written any product reviews yet.</p>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach ($reviews as $rev): ?>
        <div class="border-bottom pb-3">
          <div class="d-flex justify-content-between">
            <a href="/products/<?= e($rev['product_slug']) ?>" class="fw-semibold text-dark text-decoration-none"><?= e($rev['product_name']) ?></a>
            <span class="badge bg-light text-dark border"><?= e($rev['moderation_status']) ?></span>
          </div>
          <div class="text-warning small my-1"><?= str_repeat('★', (int) $rev['rating']) ?></div>
          <p class="small text-secondary mb-1"><?= e($rev['comment']) ?></p>
          <?php if (!empty($rev['response_text'])): ?>
            <div class="small bg-light p-2 rounded mt-2"><strong>Seller Reply:</strong> <?= e($rev['response_text']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>


@endsection
