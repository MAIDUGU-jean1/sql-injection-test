<?php
declare(strict_types=1);
/**
 * Isolated Security Laboratory Layout.
 * Connects exclusively to marketx_lab synthetic data and displays mandatory authorization warning.
 *
 * @var string $title @var string $content @var string $currentPath @var \App\Models\User $currentUser @var callable $renderPartial
 */
$labModules = [
    ['url' => '/lab', 'label' => 'Lab Overview', 'icon' => 'flask-conical'],
    ['url' => '/lab/sqli', 'label' => '1. SQL Injection', 'icon' => 'database'],
    ['url' => '/lab/xss', 'label' => '2. Cross-Site Scripting', 'icon' => 'code-2'],
    ['url' => '/lab/csrf', 'label' => '3. CSRF', 'icon' => 'shield-alert'],
    ['url' => '/lab/idor', 'label' => '4. Broken Access / IDOR', 'icon' => 'lock-open'],
    ['url' => '/lab/auth-session', 'label' => '5. Auth & Sessions', 'icon' => 'key'],
    ['url' => '/lab/file-upload', 'label' => '6. File Upload Flaws', 'icon' => 'upload-cloud'],
    ['url' => '/lab/advanced', 'label' => '7. Advanced Flaws', 'icon' => 'cpu'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'MarketX Security Lab') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/css/marketx.css" rel="stylesheet">
</head>
<body>
<div class="mx-dash-wrapper">
  <aside id="mxSidebar" class="mx-sidebar">
    <div class="p-3 border-bottom border-secondary-subtle">
      <a href="/lab" class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold">
        <img src="/assets/images/brand/logo.svg" alt="MarketX" width="28" height="28">
        <span>Security Lab</span>
      </a>
      <div class="mt-1"><span class="badge bg-warning text-dark">ISOLATED DB: marketx_lab</span></div>
    </div>
    <nav class="nav flex-column py-2 flex-grow-1">
      <?php foreach ($labModules as $mod): ?>
        <?php $active = is_active_path($currentPath ?? '/lab', $mod['url'], $mod['url'] === '/lab'); ?>
        <a class="nav-link <?= $active ? 'active' : '' ?>" href="<?= e($mod['url']) ?>">
          <i data-lucide="<?= e($mod['icon']) ?>" style="width:16px;height:16px;"></i>
          <span><?= e($mod['label']) ?></span>
        </a>
      <?php endforeach; ?>
      <div class="nav-section-title mt-3">Navigation</div>
      <a class="nav-link" href="<?= e(role_dashboard_path($currentUser->roles)) ?>">
        <i data-lucide="arrow-left" style="width:16px;height:16px;"></i>
        <span>Back to Dashboard</span>
      </a>
      <?php if ($currentUser->hasAnyRole(['admin', 'super_admin'])): ?>
        <a class="nav-link" href="/forensics">
          <i data-lucide="search-check" style="width:16px;height:16px;"></i>
          <span>Forensics Center</span>
        </a>
      <?php endif; ?>
    </nav>
  </aside>

  <div class="mx-dash-main">
    <header class="mx-topbar">
      <div class="d-flex align-items-center gap-2">
        <button id="mxSidebarToggle" class="btn btn-sm btn-outline-secondary d-lg-none" type="button">
          <i data-lucide="menu" style="width:18px;height:18px;"></i>
        </button>
        <span class="fw-semibold text-dark">MarketX Security Laboratory</span>
        <span class="badge bg-success-subtle text-success border border-success-subtle">Synthetic Data Only</span>
      </div>
      <div class="d-flex align-items-center gap-2 small">
        <span class="text-muted">Learner: <strong><?= e($currentUser->name) ?></strong></span>
      </div>
    </header>

    <div class="p-4 flex-grow-1">
      <div class="mx-lab-banner mb-4 d-flex align-items-start gap-3">
        <i data-lucide="shield-alert" style="width:20px;height:20px;flex-shrink:0;" class="mt-1"></i>
        <div class="small">
          <strong>Authorized Training Environment Only:</strong> All tests inside MarketX Security Lab run exclusively against synthetic training records in <code>marketx_lab</code> and non-executable sandboxes. Never test against production systems without explicit written authorization.
        </div>
      </div>

      <?= $renderPartial('components/flash') ?>
      <?= $content ?>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>

