@extends('layouts.lab')
@section('content')
<?php
/** @var array $exercise @var array|null $result @var string $labDemoSid @var callable $renderPartial */
echo view('security-lab._header', ['exercise' => $exercise])->render();
?>

<div class="mx-card p-4 mb-4">
  <h6 class="fw-bold mb-3">Authentication &amp; Session Weakness Simulator</h6>
  <p class="small text-muted">Active Synthetic Lab Demo Session ID: <code class="fw-bold"><?= e($labDemoSid) ?></code></p>

  <form action="/lab/auth-session" method="post" class="row g-3">
    @csrf
    <div class="col-md-4">
      <label class="form-label small fw-medium">Scenario</label>
      <select name="scenario" class="form-select form-select-sm">
        <option value="password_policy">1. Weak vs Strong Password Policy</option>
        <option value="session_fixation">2. Session Fixation vs Regeneration</option>
        <option value="reset_token">3. Predictable vs CSPRNG Reset Token</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Mode</label>
      <select name="mode" class="form-select form-select-sm">
        <option value="vulnerable">Vulnerable</option>
        <option value="secure">Secure</option>
      </select>
    </div>
    <div class="col-md-4 d-flex align-items-end">
      <button type="submit" class="btn btn-sm mx-btn-accent w-100">Run Test</button>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Test Password</label>
      <input type="text" name="test_password" class="form-control form-control-sm" value="1234">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Supplied Session ID (Fixation)</label>
      <input type="text" name="lab_sid" class="form-control form-control-sm font-mono" value="ATTACKER_FIXED_SID_999">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Synthetic Account ID (Reset Token)</label>
      <input type="number" name="account_id" class="form-control form-control-sm" value="1" min="1" max="4">
    </div>
  </form>

  <?php if ($result !== null): ?>
    <hr>
    <div class="alert alert-info small mb-2"><?= e($result['details']) ?></div>
    <pre class="mx-code-box mb-0"><code><?= e(json_encode($result, JSON_PRETTY_PRINT)) ?></code></pre>
  <?php endif; ?>
</div>

<?= view('security-lab._footer', [
    'exercise' => $exercise,
    'vulnCode' => "// VULNERABLE: Reuses pre-login session ID & sequential reset tokens\n\$token = 'reset-' . (1000 + \$accountId);",
    'secCode' => "// SECURE: Regenerates session ID on login & uses CSPRNG tokens\nsession_regenerate_id(true);\n\$tokenHash = hash('sha256', bin2hex(random_bytes(32)));",
])->render() ?>


@endsection
