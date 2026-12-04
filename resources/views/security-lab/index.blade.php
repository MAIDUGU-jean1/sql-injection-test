@extends('layouts.lab')
@section('content')
<?php
/** @var array $exercises */
$doneCount = count(array_filter($exercises, static fn(array $ex): bool => ($ex['completion_status'] ?? '') === 'completed'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">MarketX Security Laboratory</h4>
    <p class="text-muted small mb-0">Practice offensive testing and defensive remediation side by side using isolated synthetic data.</p>
  </div>
  <div class="mx-card px-3 py-2 small">
    Progress: <strong><?= $doneCount ?> / <?= count($exercises) ?></strong> modules completed
  </div>
</div>

<div class="row g-3">
  <?php foreach ($exercises as $ex): ?>
    <?php $isDone = ($ex['completion_status'] ?? '') === 'completed'; ?>
    <div class="col-md-6 col-lg-4">
      <div class="mx-card p-4 h-100 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="badge bg-light text-dark border text-uppercase"><?= e($ex['difficulty']) ?></span>
          <span class="badge bg-<?= $isDone ? 'success' : 'secondary' ?>-subtle text-<?= $isDone ? 'success' : 'secondary' ?>">
            <?= $isDone ? 'Completed' : 'Pending' ?>
          </span>
        </div>
        <h6 class="fw-bold mb-2"><?= e($ex['title']) ?></h6>
        <p class="small text-muted mb-3"><?= e($ex['description']) ?></p>
        <div class="mt-auto">
          <a href="/lab/<?= e($ex['slug']) ?>" class="btn btn-sm mx-btn-primary w-100">Launch Module →</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>


@endsection
