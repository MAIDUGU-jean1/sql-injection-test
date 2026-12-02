<?php
declare(strict_types=1);
/** @var array $exercise @var string $vulnCode @var string $secCode */
?>
<div class="row g-4 mt-2">
  <div class="col-lg-6">
    <div class="mx-card p-4 h-100">
      <div class="badge bg-danger-subtle text-danger mb-2">Vulnerable Implementation</div>
      <pre class="mx-code-box mb-0"><code><?= e($vulnCode) ?></code></pre>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="mx-card p-4 h-100">
      <div class="badge bg-success-subtle text-success mb-2">Secure Implementation</div>
      <pre class="mx-code-box mb-0"><code><?= e($secCode) ?></code></pre>
    </div>
  </div>
</div>

<div class="mx-card p-4 mt-4">
  <div class="row g-4 align-items-start">
    <div class="col-lg-6">
      <h6 class="fw-bold">Remediation Explanation</h6>
      <p class="small text-secondary mb-0"><?= e($exercise['remediation']) ?></p>
    </div>
    <div class="col-lg-6">
      <h6 class="fw-bold">Record Lab Progress &amp; Forensic Notes</h6>
      <form action="/lab/complete" method="post" class="d-grid gap-2">
        <?= csrf_field() ?>
        <input type="hidden" name="exercise_id" value="<?= (int) $exercise['id'] ?>">
        <input type="hidden" name="slug" value="<?= e($exercise['slug']) ?>">
        <div class="row g-2">
          <div class="col-6">
            <select name="mode_tested" class="form-select form-select-sm">
              <option value="vulnerable">Tested Vulnerable Mode</option>
              <option value="secure" selected>Verified Secure Mode</option>
            </select>
          </div>
          <div class="col-6">
            <select name="status" class="form-select form-select-sm">
              <option value="in_progress" <?= ($exercise['completion_status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
              <option value="completed" <?= ($exercise['completion_status'] ?? '') === 'completed' ? 'selected' : '' ?>>Mark Completed</option>
            </select>
          </div>
        </div>
        <textarea name="learner_notes" rows="2" class="form-control form-control-sm" placeholder="Document your payload, HTTP observations, and remediation takeaway..."><?= e($exercise['learner_notes'] ?? '') ?></textarea>
        <button type="submit" class="btn btn-sm mx-btn-primary">Save Progress</button>
      </form>
    </div>
  </div>
</div>

