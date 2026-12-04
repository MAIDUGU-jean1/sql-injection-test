@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $backups */
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Database Backup Procedures</h4>
    <p class="text-muted small mb-0">Generate and download full SQL snapshots stored outside the public web root in <code>storage/backups/</code>.</p>
  </div>
  <form action="/super-admin/backups/create" method="post">
    @csrf
    <button type="submit" class="btn mx-btn-accent">Generate SQL Snapshot</button>
  </form>
</div>

<div class="mx-card p-3">
  <?php if ($backups === []): ?>
    <p class="text-muted small p-3 mb-0">No backup snapshots generated yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light"><tr><th>Filename</th><th>Size</th><th>Created (UTC)</th><th>SHA-256 Digest</th><th class="text-end">Download</th></tr></thead>
        <tbody>
          <?php foreach ($backups as $b): ?>
            <tr>
              <td class="font-mono fw-semibold"><?= e($b['name']) ?></td>
              <td><?= number_format((int) $b['size']) ?> bytes</td>
              <td><?= e($b['modified']) ?></td>
              <td class="font-mono" style="font-size:0.75rem;"><?= e($b['sha256']) ?></td>
              <td class="text-end"><a href="/super-admin/backups/<?= e($b['name']) ?>/download" class="btn btn-sm btn-outline-dark">Download</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>


@endsection
