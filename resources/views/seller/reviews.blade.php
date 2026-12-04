@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $reviews */
?>
<h4 class="fw-bold mb-3">Customer Product Reviews</h4>
<div class="mx-card p-4">
  <?php if ($reviews === []): ?>
    <p class="text-muted small mb-0">No reviews received yet.</p>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach ($reviews as $r): ?>
        <div class="border-bottom pb-3">
          <div class="d-flex justify-content-between small">
            <strong><?= e($r['product_name']) ?> — <?= e($r['buyer_name']) ?></strong>
            <span class="text-warning"><?= str_repeat('★', (int) $r['rating']) ?></span>
          </div>
          <p class="small text-secondary my-1"><?= e($r['comment']) ?></p>
          <?php if (!empty($r['response_text'])): ?>
            <div class="small bg-light p-2 rounded"><strong>Your Reply:</strong> <?= e($r['response_text']) ?></div>
          <?php else: ?>
            <form action="/seller/reviews/<?= (int) $r['id'] ?>/respond" method="post" class="d-flex gap-2 mt-2">
              @csrf
              <input type="text" name="response_text" class="form-control form-control-sm" placeholder="Write a public seller response..." required>
              <button type="submit" class="btn btn-sm mx-btn-primary">Reply</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>


@endsection
