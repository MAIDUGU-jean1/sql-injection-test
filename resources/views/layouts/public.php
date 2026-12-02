<?php
declare(strict_types=1);
/** @var string $title @var string $content @var \App\Models\User|null $currentUser @var callable $renderPartial */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'MarketX') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/css/marketx.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
  <?= $renderPartial('components/navbar') ?>
  <main class="flex-grow-1">
    <div class="container py-4">
      <?= $renderPartial('components/flash') ?>
      <?= $content ?>
    </div>
  </main>
  <?= $renderPartial('components/footer') ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>

