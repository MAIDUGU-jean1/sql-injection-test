@extends('layouts.lab')
@section('content')
<?php
/** @var array $exercise @var array|null $result @var array $uploads @var callable $renderPartial */
echo view('security-lab._header', ['exercise' => $exercise])->render();
?>

<div class="mx-card p-4 mb-4">
  <h6 class="fw-bold mb-2">Isolated File Upload Laboratory</h6>
  <p class="small text-muted">All test uploads are stored inside <code>storage/private_uploads/lab_uploads/</code> outside the public web root with PHP execution disabled.</p>

  <form action="/lab/file-upload" method="post" enctype="multipart/form-data" class="row g-3 align-items-end mb-3">
    @csrf
    <div class="col-md-4">
      <label class="form-label small fw-medium">Validation Mode</label>
      <select name="mode" class="form-select form-select-sm">
        <option value="vulnerable">Vulnerable (Trust Client MIME &amp; Filename)</option>
        <option value="secure">Secure (finfo Magic Bytes + UUID Rename)</option>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label small fw-medium">Test File (max 1 MB)</label>
      <input type="file" name="lab_file" class="form-control form-control-sm" required>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-sm mx-btn-accent w-100">Test Upload</button>
    </div>
  </form>

  <?php if ($result !== null): ?>
    <div class="alert alert-<?= !empty($result['ok']) ? ($result['mode'] === 'vulnerable' ? 'warning' : 'success') : 'info' ?> small">
      <?= e($result['message']) ?>
    </div>
  <?php endif; ?>

  <?php if ($uploads !== []): ?>
    <h6 class="fw-bold small mt-3">Recent Lab Upload Telemetry</h6>
    <table class="table table-sm small mb-0">
      <thead class="table-light"><tr><th>Original</th><th>Stored Name</th><th>Client MIME</th><th>finfo MIME</th><th>Mode</th></tr></thead>
      <tbody>
        <?php foreach ($uploads as $u): ?>
          <tr>
            <td class="font-mono"><?= e($u['original_filename']) ?></td>
            <td class="font-mono"><?= e($u['stored_filename']) ?></td>
            <td class="font-mono"><?= e($u['reported_mime']) ?></td>
            <td class="font-mono"><?= e($u['detected_mime']) ?></td>
            <td><span class="badge bg-<?= $u['mode_used'] === 'secure' ? 'success' : 'danger' ?>"><?= e($u['mode_used']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?= view('security-lab._footer', [
    'exercise' => $exercise,
    'vulnCode' => "// VULNERABLE: Trusts client-supplied Content-Type and original filename\nif (\$_FILES['file']['type'] === 'image/jpeg') {\n    move_uploaded_file(\$tmp, \$dir . '/' . \$_FILES['file']['name']);\n}",
    'secCode' => "// SECURE: Inspect magic bytes with finfo_file + random UUID filename\n\$mime = (new finfo(FILEINFO_MIME_TYPE))->file(\$tmp);\nif (!isset(\$allowed[\$mime])) reject();\n\$dest = \$privateDir . '/' . bin2hex(random_bytes(16)) . '.' . \$allowed[\$mime];",
])->render() ?>


@endsection
