<?php
declare(strict_types=1);
/** @var int $total @var int $page @var int $perPage @var string $baseUrl */
$totalPages = max(1, (int) ceil($total / max(1, $perPage)));
if ($totalPages <= 1) {
    return;
}
$sep = str_contains($baseUrl, '?') ? '&' : '?';
?>
<nav aria-label="Pagination" class="mt-4">
  <ul class="pagination pagination-sm justify-content-center">
    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e($baseUrl . $sep . 'page=' . max(1, $page - 1)) ?>">Previous</a>
    </li>
    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
      <li class="page-item <?= $p === $page ? 'active' : '' ?>">
        <a class="page-link" href="<?= e($baseUrl . $sep . 'page=' . $p) ?>"><?= $p ?></a>
      </li>
    <?php endfor; ?>
    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e($baseUrl . $sep . 'page=' . min($totalPages, $page + 1)) ?>">Next</a>
    </li>
  </ul>
</nav>

