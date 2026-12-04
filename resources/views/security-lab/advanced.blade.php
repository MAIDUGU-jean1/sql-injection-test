@extends('layouts.lab')
@section('content')
<?php
/** @var array $exercise @var array|null $result @var string $activeTopic @var array $labAccount @var callable $renderPartial */
echo view('security-lab._header', ['exercise' => $exercise])->render();
?>

<div class="mx-card p-4 mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h6 class="fw-bold mb-1">Advanced Vulnerabilities Workbench</h6>
      <div class="small text-muted">
        Synthetic Account #1: <code>role=<?= e($labAccount['role'] ?? 'buyer') ?></code>, <code>is_vip=<?= (int) ($labAccount['is_vip'] ?? 0) ?></code>
      </div>
    </div>
    <form action="/lab/advanced" method="post">
      @csrf
      <input type="hidden" name="action" value="reset_account">
      <button type="submit" class="btn btn-sm btn-outline-secondary">Reset Account</button>
    </form>
  </div>

  <form action="/lab/advanced" method="post" class="row g-3 mb-3">
    @csrf
    <div class="col-md-5">
      <label class="form-label small fw-medium">Vulnerability Topic</label>
      <select name="topic" class="form-select form-select-sm">
        <option value="mass_assignment" <?= $activeTopic === 'mass_assignment' ? 'selected' : '' ?>>1. Mass Assignment (role / is_vip)</option>
        <option value="business_logic" <?= $activeTopic === 'business_logic' ? 'selected' : '' ?>>2. Business Logic Flaw (Negative Quantity)</option>
        <option value="open_redirect" <?= $activeTopic === 'open_redirect' ? 'selected' : '' ?>>3. Open Redirect Validation</option>
        <option value="mock_ssrf" <?= $activeTopic === 'mock_ssrf' ? 'selected' : '' ?>>4. Local Mock SSRF Simulator</option>
        <option value="traversal" <?= $activeTopic === 'traversal' ? 'selected' : '' ?>>5. Sandboxed Directory Traversal</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Mode</label>
      <select name="mode" class="form-select form-select-sm">
        <option value="vulnerable">Vulnerable</option>
        <option value="secure">Secure</option>
      </select>
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <button type="submit" class="btn btn-sm mx-btn-accent w-100">Execute Test</button>
    </div>

    <div class="col-md-3"><label class="form-label small">Mass Assign <code>role</code></label><input type="text" name="role" class="form-control form-control-sm" value="admin"></div>
    <div class="col-md-2"><label class="form-label small"><code>is_vip</code></label><input type="text" name="is_vip" class="form-control form-control-sm" value="1"></div>
    <div class="col-md-2"><label class="form-label small">Quantity (Logic)</label><input type="number" name="quantity" class="form-control form-control-sm" value="-5"></div>
    <div class="col-md-5"><label class="form-label small">Redirect <code>next</code> / Mock SSRF URL / Sandbox File</label><input type="text" name="file" class="form-control form-control-sm font-mono" value="../internal/lab_secret.txt"></div>
    <input type="hidden" name="next" value="https://phishing.example.com">
    <input type="hidden" name="target_url" value="http://mock-metadata.local/latest/meta-data/iam">
  </form>

  <?php if ($result !== null): ?>
    <div class="alert alert-info small"><?= e($result['message']) ?></div>
    <pre class="mx-code-box mb-0"><code><?= e(json_encode($result, JSON_PRETTY_PRINT)) ?></code></pre>
  <?php endif; ?>
</div>

<?= view('security-lab._footer', [
    'exercise' => $exercise,
    'vulnCode' => "// VULNERABLE: Unfiltered \$_POST binding, negative qty, unvalidated realpath\n\$content = file_get_contents(\$guidesDir . '/' . \$_POST['file']);",
    'secCode' => "// SECURE: Field allowlists, positive range checks, canonical realpath jail\n\$safe = realpath(\$guidesDir . '/' . basename(\$file));\nif (!\$safe || !str_starts_with(\$safe, \$guidesDir)) abort(403);",
])->render() ?>


@endsection
