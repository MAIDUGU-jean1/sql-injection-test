@extends('layouts.lab')
@section('content')
<?php
/** @var array $exercise @var array $labAccount @var array|null $csrfResult @var callable $renderPartial */
echo view('security-lab._header', ['exercise' => $exercise])->render();
?>

<?php if ($csrfResult !== null): ?>
  <div class="alert alert-<?= $csrfResult['ok'] ? 'warning' : 'success' ?>"><?= e($csrfResult['message']) ?></div>
<?php endif; ?>

<div class="mx-card p-4 mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h6 class="fw-bold mb-1">Synthetic Target Account: <code><?= e($labAccount['username'] ?? 'alex_lab') ?></code></h6>
      <div class="small">Current Email in <code>marketx_lab</code>: <strong class="font-mono"><?= e($labAccount['email'] ?? 'alex@lab.local') ?></strong></div>
    </div>
    <form action="/lab/csrf" method="post">
      @csrf
      <input type="hidden" name="action" value="reset">
      <button type="submit" class="btn btn-sm btn-outline-secondary">Reset Synthetic Email</button>
    </form>
  </div>

  <div class="row g-4">
    <div class="col-md-6">
      <div class="border border-danger rounded p-3 h-100">
        <div class="badge bg-danger mb-2">Vulnerable Endpoint (No CSRF Check)</div>
        <p class="small text-muted">Submits to <code>/lab/csrf/vulnerable-submit</code> without any synchronizer token.</p>
        <form action="/lab/csrf/vulnerable-submit" method="post" class="d-grid gap-2">
          <input type="email" name="new_email" class="form-control form-control-sm" value="forged@attacker.test" required>
          <button type="submit" class="btn btn-sm btn-danger">Simulate Forged Cross-Site POST</button>
        </form>
      </div>
    </div>
    <div class="col-md-6">
      <div class="border border-success rounded p-3 h-100">
        <div class="badge bg-success mb-2">Protected Endpoint (CSRF Token Required)</div>
        <p class="small text-muted">Submits to <code>/lab/csrf/secure-submit</code> validated by <code>CsrfMiddleware</code> + <code>hash_equals()</code>.</p>
        <form action="/lab/csrf/secure-submit" method="post" class="d-grid gap-2 mb-2">
          @csrf
          <input type="email" name="new_email" class="form-control form-control-sm" value="legit.alex@lab.local" required>
          <button type="submit" class="btn btn-sm btn-success">Submit With Valid CSRF Token</button>
        </form>
        <form action="/lab/csrf/secure-submit" method="post">
          <input type="hidden" name="new_email" value="attacker@evil.test">
          <button type="submit" class="btn btn-sm btn-outline-success w-100">Test Forged POST Against Protected Endpoint (Expect 403)</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?= view('security-lab._footer', [
    'exercise' => $exercise,
    'vulnCode' => "// VULNERABLE: Accepts any POST without verifying origin or token\n\$labDb->prepare('UPDATE lab_accounts SET email = ? WHERE id = 1')->execute([\$_POST['new_email']]);",
    'secCode' => "// SECURE: Verify per-session CSPRNG token with hash_equals()\nif (!Csrf::validate(\$_POST['_csrf_token'] ?? null)) {\n    return Response::json(['error' => 'Invalid CSRF token'], 403);\n}",
])->render() ?>


@endsection
