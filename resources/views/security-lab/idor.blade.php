@extends('layouts.lab')
@section('content')
<?php
/** @var array $exercise @var string $mode @var string $scenario @var array|null $result @var callable $renderPartial */
echo view('security-lab._header', ['exercise' => $exercise])->render();
?>

<div class="mx-card p-4 mb-4">
  <h6 class="fw-bold mb-3">IDOR &amp; Broken Access Control Simulator (Signed in as synthetic buyer <code>alex_lab</code>, ID #1)</h6>
  <form action="/lab/idor" method="post" class="row g-3 mb-3">
    @csrf
    <div class="col-md-4">
      <label class="form-label small fw-medium">Scenario</label>
      <select name="scenario" class="form-select form-select-sm">
        <option value="order" <?= $scenario === 'order' ? 'selected' : '' ?>>1. Horizontal IDOR (Orders 1001–1004)</option>
        <option value="role" <?= $scenario === 'role' ? 'selected' : '' ?>>2. Vertical Role Bypass</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Mode</label>
      <select name="mode" class="form-select form-select-sm">
        <option value="vulnerable" <?= $mode === 'vulnerable' ? 'selected' : '' ?>>Vulnerable (No Ownership/RBAC Check)</option>
        <option value="secure" <?= $mode === 'secure' ? 'selected' : '' ?>>Secure (Strict Ownership + RBAC)</option>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-medium">Order ID</label>
      <input type="number" name="order_id" class="form-control form-control-sm" value="<?= e($_POST['order_id'] ?? '1004') ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-medium">Claimed Role</label>
      <input type="text" name="claimed_role" class="form-control form-control-sm" value="<?= e($_POST['claimed_role'] ?? 'admin') ?>">
    </div>
    <div class="col-12">
      <button type="submit" class="btn btn-sm mx-btn-accent">Send Request</button>
    </div>
  </form>

  <?php if ($result !== null): ?>
    <div class="alert alert-<?= $result['status_code'] === 200 ? 'warning' : 'success' ?> small">
      <strong>HTTP <?= (int) $result['status_code'] ?>:</strong> <?= e($result['message']) ?>
    </div>
    <?php if (!empty($result['data'])): ?>
      <pre class="mx-code-box mb-0"><code><?= e(json_encode($result['data'], JSON_PRETTY_PRINT)) ?></code></pre>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?= view('security-lab._footer', [
    'exercise' => $exercise,
    'vulnCode' => "// VULNERABLE IDOR: Fetches record strictly by user-supplied ID\n\$stmt = \$labDb->prepare('SELECT * FROM lab_orders WHERE id = :id');\n\$stmt->execute([':id' => \$orderId]);",
    'secCode' => "// SECURE: Binds ownership to authenticated session user\n\$stmt = \$labDb->prepare('SELECT * FROM lab_orders WHERE id = :id AND account_id = :aid');\n\$stmt->execute([':id' => \$orderId, ':aid' => \$sessionAccountId]);",
])->render() ?>


@endsection
