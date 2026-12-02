<?php
declare(strict_types=1);
/** @var array $exercise */
$isDone = ($exercise['completion_status'] ?? '') === 'completed';
?>
<div class="mx-card p-4 mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
    <div>
      <span class="badge bg-light text-dark border text-uppercase mb-1"><?= e($exercise['difficulty'] ?? 'beginner') ?></span>
      <h4 class="fw-bold mb-1"><?= e($exercise['title']) ?></h4>
    </div>
    <span class="badge bg-<?= $isDone ? 'success' : 'warning' ?>-subtle text-<?= $isDone ? 'success' : 'dark' ?> fs-6">
      <?= $isDone ? 'Completed' : 'In Training' ?>
    </span>
  </div>
  <p class="text-secondary small mb-3"><?= e($exercise['description']) ?></p>

  <div class="row g-3 small">
    <div class="col-md-6">
      <div class="bg-light p-3 rounded border h-100">
        <strong class="d-block mb-1">Learning Objectives</strong>
        <div class="text-muted"><?= nl2br(e($exercise['objectives'])) ?></div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="bg-light p-3 rounded border h-100">
        <strong class="d-block mb-1">Expected Observations &amp; Evidence</strong>
        <div class="text-muted mb-2"><?= e($exercise['expected_observations']) ?></div>
        <div class="text-secondary"><strong>Evidence to Collect:</strong> <?= e($exercise['evidence_to_collect']) ?></div>
      </div>
    </div>
  </div>
</div>

