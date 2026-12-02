<?php
declare(strict_types=1);
$types = [
    'success' => 'alert-success',
    'error' => 'alert-danger',
    'warning' => 'alert-warning',
    'info' => 'alert-info',
];
foreach ($types as $key => $cls):
    $msg = flash($key);
    if ($msg): ?>
      <div class="alert <?= $cls ?> alert-dismissible fade show shadow-sm" role="alert">
        <?= e($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
<?php endif;
endforeach;

