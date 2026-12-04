@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $results @var array $filters @var callable $renderPartial */
?>
<h4 class="fw-bold mb-3">Security Event Explorer</h4>

<div class="mx-card p-3 mb-4">
  <form action="/forensics/events" method="get" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-medium">Keyword / IP / Path</label>
      <input type="text" name="q" value="<?= e($filters['q'] ?? '') ?>" class="form-control form-control-sm" placeholder="e.g. 198.51.100 or UNION">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-medium">Event Type</label>
      <input type="text" name="event_type" value="<?= e($filters['event_type'] ?? '') ?>" class="form-control form-control-sm" placeholder="login_failed">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-medium">Severity</label>
      <select name="severity" class="form-select form-select-sm">
        <option value="">All</option>
        <?php foreach (['info', 'low', 'medium', 'high', 'critical'] as $sev): ?>
          <option value="<?= $sev ?>" <?= ($filters['severity'] ?? '') === $sev ? 'selected' : '' ?>><?= ucfirst($sev) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-medium">From Date</label>
      <input type="date" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>" class="form-control form-control-sm">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-medium">To Date</label>
      <input type="date" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>" class="form-control form-control-sm">
    </div>
    <div class="col-md-1">
      <button type="submit" class="btn btn-sm mx-btn-primary w-100">Go</button>
    </div>
  </form>
</div>

<div class="mx-card p-3">
  <div class="d-flex justify-content-between align-items-center mb-2 small text-muted">
    <span>Showing <?= count($results['items']) ?> of <?= (int) $results['total'] ?> events</span>
    <form action="/forensics/export" method="post" class="d-inline">
      @csrf
      <input type="hidden" name="format" value="csv">
      <input type="hidden" name="download_now" value="1">
      <button type="submit" class="btn btn-sm btn-outline-dark">Export All Events (CSV + SHA-256)</button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light">
        <tr><th>ID</th><th>Timestamp</th><th>Type</th><th>Severity</th><th>Actor</th><th>Source IP</th><th>Endpoint</th><th>Description</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($results['items'] as $ev): ?>
          <tr>
            <td class="font-mono">#<?= (int) $ev['id'] ?></td>
            <td class="text-nowrap"><?= format_date($ev['created_at']) ?></td>
            <td class="font-mono fw-semibold"><?= e($ev['event_type']) ?></td>
            <td><span class="badge bg-<?= in_array($ev['severity'], ['high', 'critical'], true) ? 'danger' : ($ev['severity'] === 'medium' ? 'warning text-dark' : 'secondary') ?>"><?= e($ev['severity']) ?></span></td>
            <td><?= e($ev['user_email'] ?? 'Anonymous') ?></td>
            <td class="font-mono"><?= e($ev['source_ip']) ?></td>
            <td class="font-mono"><?= e(($ev['request_method'] ?? '') . ' ' . ($ev['request_path'] ?? '')) ?></td>
            <td><?= e($ev['event_description']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= e($ev['investigation_status']) ?></span></td>
            <td class="text-end"><a href="/forensics/events/<?= (int) $ev['id'] ?>" class="btn btn-sm btn-outline-dark">Inspect</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= view('components.pagination', [
      'total' => $results['total'],
      'page' => $results['page'],
      'perPage' => $results['perPage'],
      'baseUrl' => '/forensics/events?q=' . urlencode((string) ($filters['q'] ?? '')) . '&severity=' . urlencode((string) ($filters['severity'] ?? '')),
  ])->render() ?>
</div>


@endsection
