<div class="mx-card p-5 text-center my-4">
  <div class="badge bg-danger-subtle text-danger mb-2">HTTP 500</div>
  <h2 class="fw-bold mb-2">Unexpected Server Error</h2>
  <p class="text-muted mb-3"><?= e($errorMessage ?? 'An internal error occurred.') ?></p>
  <?php if (!empty($debug) && !empty($errorTrace)): ?>
    <pre class="mx-code-box text-start small"><?= e($errorTrace) ?></pre>
  <?php endif; ?>
  <a href="/" class="btn mx-btn-primary mt-3">Return Home</a>
</div>

