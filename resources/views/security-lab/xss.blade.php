@extends('layouts.lab')
@section('content')
<?php
/** @var array $exercise @var string $mode @var string $reflectedInput @var array $comments @var callable $renderPartial */
echo view('security-lab._header', ['exercise' => $exercise])->render();
?>

<div class="d-flex gap-2 mb-3">
  <a href="/lab/xss?mode=vulnerable&q=<?= urlencode($reflectedInput) ?>" class="btn btn-sm <?= $mode === 'vulnerable' ? 'btn-danger' : 'btn-outline-danger' ?>">Vulnerable Mode</a>
  <a href="/lab/xss?mode=secure&q=<?= urlencode($reflectedInput) ?>" class="btn btn-sm <?= $mode === 'secure' ? 'btn-success' : 'btn-outline-success' ?>">Secure Mode</a>
</div>

<div class="row g-4 mb-4">
  <!-- Reflected XSS -->
  <div class="col-lg-6">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-2">1. Reflected XSS Sandbox</h6>
      <form action="/lab/xss" method="get" class="d-flex gap-2 mb-3">
        <input type="hidden" name="mode" value="<?= e($mode) ?>">
        <input type="text" name="q" class="form-control form-control-sm font-mono" value="<?= e($reflectedInput) ?>" placeholder='<img src=x onerror="document.getElementById(&quot;xss-canary&quot;).textContent=&quot;EXECUTED&quot;">'>
        <button type="submit" class="btn btn-sm mx-btn-primary">Test</button>
      </form>
      <div class="p-3 rounded border bg-light small">
        <div class="text-muted mb-1">Rendered Output (<?= e(strtoupper($mode)) ?>):</div>
        <div id="reflectedOutput">
          <?php if ($mode === 'vulnerable'): ?>
            <?= $reflectedInput /* INTENTIONALLY UNESCAPED IN ISOLATED LAB DEMO */ ?>
          <?php else: ?>
            <?= e($reflectedInput) ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="mt-2 small">Canary Status: <span id="xss-canary" class="badge bg-secondary">Not Triggered</span></div>
    </div>
  </div>

  <!-- DOM-Based XSS -->
  <div class="col-lg-6">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-2">2. DOM-Based XSS Sandbox</h6>
      <p class="small text-muted mb-2">Tests client-side <code>innerHTML</code> (vulnerable) vs <code>textContent</code> (secure).</p>
      <div class="input-group input-group-sm mb-3">
        <input type="text" id="domPayloadInput" class="form-control font-mono" value='<img src=x onerror="document.getElementById(&#39;dom-canary&#39;).textContent=&#39;DOM_XSS_FIRED&#39;">'>
        <button type="button" id="runDomXssBtn" class="btn mx-btn-accent">Render in DOM</button>
      </div>
      <div class="p-3 rounded border bg-light small" id="domSinkBox">Waiting for input...</div>
      <div class="mt-2 small">DOM Canary: <span id="dom-canary" class="badge bg-secondary">Not Triggered</span></div>
    </div>
  </div>
</div>

<!-- Stored XSS -->
<div class="mx-card p-4 mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0">3. Stored XSS (<code>marketx_lab.lab_comments</code>)</h6>
    <form action="/lab/xss" method="post">
      @csrf
      <input type="hidden" name="action" value="reset">
      <button type="submit" class="btn btn-sm btn-outline-secondary">Reset Comments</button>
    </form>
  </div>
  <form action="/lab/xss" method="post" class="row g-2 mb-3">
    @csrf
    <input type="hidden" name="mode" value="<?= e($mode) ?>">
    <div class="col-md-3"><input type="text" name="author" class="form-control form-control-sm" value="lab_learner" placeholder="Author"></div>
    <div class="col-md-7"><input type="text" name="comment_body" class="form-control form-control-sm font-mono" placeholder="Enter comment or XSS probe..." required></div>
    <div class="col-md-2"><button type="submit" class="btn btn-sm mx-btn-primary w-100">Post Comment</button></div>
  </form>
  <div class="d-grid gap-2">
    <?php foreach ($comments as $c): ?>
      <div class="border rounded p-2 small bg-light">
        <strong><?= e($c['author_name']) ?>:</strong>
        <?php if ($mode === 'vulnerable'): ?>
          <?= $c['comment_body'] /* INTENTIONALLY UNESCAPED IN ISOLATED LAB DEMO */ ?>
        <?php else: ?>
          <?= e($c['comment_body']) ?>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
document.getElementById('runDomXssBtn')?.addEventListener('click', () => {
  const val = document.getElementById('domPayloadInput').value;
  const box = document.getElementById('domSinkBox');
  <?php if ($mode === 'vulnerable'): ?>
    box.innerHTML = val;
  <?php else: ?>
    box.textContent = val;
  <?php endif; ?>
});
</script>

<?= view('security-lab._footer', [
    'exercise' => $exercise,
    'vulnCode' => "// VULNERABLE: Raw HTML & innerHTML sink\necho \$_GET['q'];\ndocument.getElementById('box').innerHTML = payload;",
    'secCode' => "// SECURE: Context-aware escaping & safe DOM API\necho htmlspecialchars(\$q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');\ndocument.getElementById('box').textContent = payload;",
])->render() ?>


@endsection
