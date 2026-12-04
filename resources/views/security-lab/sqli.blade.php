@extends('layouts.lab')
@section('content')
<?php
/** @var array $exercise @var array|null $result @var string $lastScenario @var string $lastMode @var callable $renderPartial */
echo view('security-lab._header', ['exercise' => $exercise])->render();
?>

<div class="mx-card p-4 mb-4">
  <h6 class="fw-bold mb-3">Interactive SQL Injection Workbench (<code>marketx_lab</code>)</h6>
  <form action="/lab/sqli" method="post" class="row g-3">
    @csrf
    <div class="col-md-4">
      <label class="form-label small fw-medium">Scenario</label>
      <select name="scenario" id="sqliScenario" class="form-select form-select-sm">
        <option value="login" <?= $lastScenario === 'login' ? 'selected' : '' ?>>1. Vulnerable Login Bypass</option>
        <option value="search" <?= $lastScenario === 'search' ? 'selected' : '' ?>>2. Product Search Injection</option>
        <option value="filter" <?= $lastScenario === 'filter' ? 'selected' : '' ?>>3. Category Filter Injection</option>
        <option value="lookup" <?= $lastScenario === 'lookup' ? 'selected' : '' ?>>4. Account Record Lookup</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Execution Mode</label>
      <select name="mode" class="form-select form-select-sm">
        <option value="vulnerable" <?= $lastMode === 'vulnerable' ? 'selected' : '' ?>>Vulnerable (Unsafe Concatenation)</option>
        <option value="secure" <?= $lastMode === 'secure' ? 'selected' : '' ?>>Secure (PDO Prepared Statement)</option>
      </select>
    </div>
    <div class="col-md-4 d-flex align-items-end">
      <button type="submit" class="btn btn-sm mx-btn-accent w-100">Execute Query</button>
    </div>

    <div class="col-md-6">
      <label class="form-label small fw-medium">Username (Login) / Search Term (Search)</label>
      <input type="text" name="username" class="form-control form-control-sm font-mono" value="<?= e($_POST['username'] ?? "alex_lab' OR '1'='1' -- ") ?>" placeholder="e.g. ' OR '1'='1' -- ">
    </div>
    <div class="col-md-6">
      <label class="form-label small fw-medium">Password (Login)</label>
      <input type="text" name="password" class="form-control form-control-sm font-mono" value="<?= e($_POST['password'] ?? 'wrongpass') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Search <code>q</code> (Search scenario)</label>
      <input type="text" name="q" class="form-control form-control-sm font-mono" value="<?= e($_POST['q'] ?? "UART%' OR is_hidden = 1 -- ") ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Category ID (Filter scenario)</label>
      <input type="text" name="category_id" class="form-control form-control-sm font-mono" value="<?= e($_POST['category_id'] ?? '1 OR 1=1') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Account ID (Lookup scenario)</label>
      <input type="text" name="account_id" class="form-control form-control-sm font-mono" value="<?= e($_POST['account_id'] ?? '1 OR 1=1') ?>">
    </div>
  </form>

  <?php if ($result !== null): ?>
    <hr class="my-4">
    <div class="mb-2">
      <span class="badge bg-<?= $result['mode'] === 'secure' ? 'success' : 'danger' ?>"><?= e(strtoupper($result['mode'])) ?> MODE</span>
      <span class="small ms-2 fw-semibold"><?= e($result['observation']) ?></span>
    </div>
    <div class="small fw-semibold mb-1">Constructed SQL Query:</div>
    <pre class="mx-code-box mb-3"><code><?= e($result['sql']) ?></code></pre>
    <?php if (!empty($result['error'])): ?>
      <div class="alert alert-danger small"><?= e($result['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($result['rows'])): ?>
      <div class="table-responsive">
        <table class="table table-sm table-bordered small mb-0">
          <thead class="table-light">
            <tr><?php foreach (array_keys($result['rows'][0]) as $col): ?><th class="font-mono"><?= e($col) ?></th><?php endforeach; ?></tr>
          </thead>
          <tbody>
            <?php foreach ($result['rows'] as $row): ?>
              <tr><?php foreach ($row as $val): ?><td class="font-mono"><?= e($val) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?= view('security-lab._footer', [
    'exercise' => $exercise,
    'vulnCode' => "// VULNERABLE: Unsafe string interpolation\n\$sql = \"SELECT id, username, role FROM lab_accounts WHERE username = '{\$user}' AND password_plain_demo = '{\$pass}'\";\n\$rows = \$labDb->query(\$sql)->fetchAll();",
    'secCode' => "// SECURE: PDO prepared statement with bound parameters\n\$stmt = \$labDb->prepare('SELECT id, username, role FROM lab_accounts WHERE username = :u AND password_plain_demo = :p');\n\$stmt->execute([':u' => \$user, ':p' => \$pass]);",
])->render() ?>


@endsection
