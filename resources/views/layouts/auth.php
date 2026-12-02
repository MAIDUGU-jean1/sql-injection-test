<?php
declare(strict_types=1);
/** @var string $title @var string $content @var callable $renderPartial */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'MarketX Auth') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/css/marketx.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100 justify-content-center py-5">
  <div class="container">
    <div class="text-center mb-4">
      <a href="/" class="mx-brand-mark justify-content-center fs-4">
        <img src="/assets/images/brand/logo.svg" alt="MarketX" width="34" height="34">
        <span>MarketX</span>
      </a>
    </div>
    <div class="row justify-content-center">
      <div class="col-md-6 col-lg-5">
        <?= $renderPartial('components/flash') ?>
        <?= $content ?>
      </div>
    </div>
    <div class="text-center mt-4">
      <a href="/" class="text-decoration-none text-secondary small">← Back to Marketplace Home</a>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>

