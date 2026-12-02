<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\NavigationService;
use App\Services\NotificationService;

/**
 * Shared responsive dashboard shell used by Buyer, Seller, Administrator,
 * Super Administrator, and Digital Forensics views.
 *
 * @var string $title
 * @var string $content
 * @var string $currentPath
 * @var bool $labEnabled
 * @var string $appEnv
 * @var \App\Models\User $currentUser
 * @var array<int, array{label: string, url?: string}> $breadcrumbs
 * @var callable $renderPartial
 */
$menuSections = NavigationService::dashboardMenu($currentUser, (bool) ($labEnabled ?? false));
$unreadNotifs = 0;
try {
    $unreadNotifs = (new NotificationService(Database::marketplace()))->unreadCount($currentUser->id);
} catch (\Throwable) {
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Dashboard — MarketX') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/css/marketx.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="mx-dash-wrapper">
  <!-- Responsive Role-Adaptive Sidebar -->
  <aside id="mxSidebar" class="mx-sidebar">
    <div class="p-3 border-bottom border-secondary-subtle d-flex align-items-center justify-content-between">
      <a href="/" class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold">
        <img src="/assets/images/brand/logo.svg" alt="MarketX" width="28" height="28">
        <span>MarketX</span>
      </a>
      <span class="badge bg-warning text-dark"><?= e($currentUser->primaryRoleLabel()) ?></span>
    </div>

    <div class="flex-grow-1 overflow-auto pb-4">
      <?php foreach ($menuSections as $section): ?>
        <div class="nav-section-title"><?= e($section['section']) ?></div>
        <nav class="nav flex-column">
          <?php foreach ($section['items'] as $item): ?>
            <?php $active = is_active_path($currentPath ?? '/', $item['url'], in_array($item['url'], ['/buyer', '/seller', '/admin', '/super-admin', '/forensics', '/lab', '/'], true)); ?>
            <a class="nav-link <?= $active ? 'active' : '' ?>" href="<?= e($item['url']) ?>">
              <i data-lucide="<?= e($item['icon']) ?>" style="width:16px;height:16px;"></i>
              <span class="flex-grow-1"><?= e($item['label']) ?></span>
              <?php if (!empty($item['badge'])): ?>
                <span class="badge bg-danger-subtle text-danger" style="font-size:0.65rem;"><?= e($item['badge']) ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </nav>
      <?php endforeach; ?>
    </div>

    <div class="p-3 border-top border-secondary-subtle small text-secondary">
      <div>Env: <strong class="text-light"><?= e(strtoupper((string) ($appEnv ?? 'development'))) ?></strong></div>
      <div class="text-truncate"><?= e($currentUser->email) ?></div>
    </div>
  </aside>

  <!-- Main Workspace -->
  <div class="mx-dash-main">
    <header class="mx-topbar">
      <div class="d-flex align-items-center gap-3">
        <button id="mxSidebarToggle" class="btn btn-sm btn-outline-secondary d-lg-none" type="button" aria-label="Toggle Menu">
          <i data-lucide="menu" style="width:18px;height:18px;"></i>
        </button>
        <form action="/products" method="get" class="d-none d-md-flex align-items-center">
          <div class="input-group input-group-sm" style="width:280px;">
            <span class="input-group-text bg-white border-end-0"><i data-lucide="search" style="width:14px;height:14px;"></i></span>
            <input type="text" name="q" class="form-control border-start-0" placeholder="Search marketplace products...">
          </div>
        </form>
      </div>

      <div class="d-flex align-items-center gap-3">
        <a href="/notifications" class="btn btn-sm btn-light position-relative border" title="Notifications">
          <i data-lucide="bell" style="width:16px;height:16px;"></i>
          <?php if ($unreadNotifs > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $unreadNotifs ?></span>
          <?php endif; ?>
        </a>

        <div class="dropdown">
          <button class="btn btn-sm btn-light border dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
            <i data-lucide="user" style="width:15px;height:15px;"></i>
            <span><?= e($currentUser->name) ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li><span class="dropdown-item-text small text-muted"><?= e($currentUser->primaryRoleLabel()) ?></span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="/account/profile">Profile & Security</a></li>
            <li><a class="dropdown-item" href="/messages">Messages</a></li>
            <li><a class="dropdown-item" href="/">Storefront Home</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <form action="/logout" method="post" class="px-2">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline-danger w-100">Sign Out</button>
              </form>
            </li>
          </ul>
        </div>
      </div>
    </header>

    <div class="p-4 flex-grow-1">
      <?php if (!empty($breadcrumbs)): ?>
        <nav aria-label="breadcrumb" class="mb-3">
          <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= e(role_dashboard_path($currentUser->roles)) ?>" class="text-decoration-none">Home</a></li>
            <?php foreach ($breadcrumbs as $bc): ?>
              <?php if (!empty($bc['url'])): ?>
                <li class="breadcrumb-item"><a href="<?= e($bc['url']) ?>" class="text-decoration-none"><?= e($bc['label']) ?></a></li>
              <?php else: ?>
                <li class="breadcrumb-item active" aria-current="page"><?= e($bc['label']) ?></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ol>
        </nav>
      <?php endif; ?>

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

