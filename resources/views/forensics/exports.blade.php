@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $exports @var array $incidents @var array|null $verification */
?>
<h4 class="fw-bold mb-4">Evidence Exports &amp; SHA-256 Integrity Verification</h4>

<?php if ($verification !== null): ?>
  <div class="alert alert-<?= $verification['valid'] ? 'success' : 'danger' ?> small">
    <strong><?= e($verification['message']) ?></strong><br>
    Recorded SHA-256: <code><?= e($verification['recorded_hash']) ?></code><br>
    Computed SHA-256: <code><?= e($verification['actual_hash'] ?? 'N/A') ?></code>
  </div>
<?php endif; ?>

<div class="mx-card p-4 mb-4">
  <h6 class="fw-bold mb-3">Generate New Evidence Package</h6>
  <form action="/forensics/export" method="post" class="row g-2 align-items-end">
    @csrf
    <div class="col-md-5">
      <label class="form-label small fw-medium">Scope</label>
      <select name="incident_id" class="form-select form-select-sm">
        <option value="">All Recent Security Events (Top 250)</option>
        <?php foreach ($incidents as $inc): ?>
          <option value="<?= (int) $inc['id'] ?>"><?= e($inc['incident_code']) ?> — <?= e($inc['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Format</label>
      <select name="format" class="form-select form-select-sm">
        <option value="json">JSON Evidence Bundle</option>
        <option value="csv">CSV Log Table</option>
      </select>
    </div>
    <div class="col-md-4">
      <button type="submit" class="btn btn-sm mx-btn-primary w-100">Create &amp; Hash Evidence File</button>
    </div>
  </form>
</div>

<div class="mx-card p-3">
  <div class="table-responsive">
    <table class="table table-sm align-middle small mb-0">
      <thead class="table-light"><tr><th>File</th><th>Case</th><th>Records</th><th>SHA-256 Digest</th><th>Exported (UTC)</th><th class="text-end">Verify</th></tr></thead>
      <tbody>
        <?php foreach ($exports as $ex): ?>
          <tr>
            <td class="font-mono fw-semibold"><?= e($ex['file_name']) ?></td>
            <td class="font-mono"><?= e($ex['incident_code'] ?? 'ALL') ?></td>
            <td><?= (int) $ex['record_count'] ?></td>
            <td class="font-mono" style="font-size:0.74rem;"><?= e($ex['sha256_hash']) ?></td>
            <td><?= format_date($ex['exported_at']) ?></td>
            <td class="text-end">
              <form action="/forensics/exports/<?= (int) $ex['id'] ?>/verify" method="post">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-success">Verify SHA-256</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


@endsection
