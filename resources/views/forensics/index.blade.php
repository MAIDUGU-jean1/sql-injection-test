@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $stats @var array $incidents @var array $recentEvents */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">MarketX Forensics Center</h4>
    <p class="text-muted small mb-0">Application-level security event monitoring, incident timelines, and SHA-256 evidence exports.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="/forensics/events" class="btn btn-sm btn-outline-dark">Search Events</a>
    <a href="/forensics/incidents" class="btn btn-sm mx-btn-accent">Manage Incidents</a>
  </div>
</div>

<div class="alert alert-secondary small mb-4">
  <strong>Forensic Integrity Notice:</strong> Database logs are append-only at the application tier, but they are not tamper-proof against privileged database or OS access. Always correlate application events with Apache access/error logs and OS telemetry.
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Total Security Events</div><div class="mx-stat-value"><?= (int) $stats['total_events'] ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Unreviewed Events</div><div class="mx-stat-value text-warning"><?= (int) $stats['unreviewed_events'] ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">High / Critical Severity</div><div class="mx-stat-value text-danger"><?= (int) $stats['high_critical_events'] ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Open Incidents</div><div class="mx-stat-value"><?= (int) $stats['open_incidents'] ?></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="mx-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Latest Security Events</h6>
        <a href="/forensics/events" class="small text-decoration-none">Full Event Explorer →</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle small mb-0">
          <thead class="table-light"><tr><th>Type</th><th>Severity</th><th>Source IP</th><th>Path</th><th>Time (UTC)</th></tr></thead>
          <tbody>
            <?php foreach ($recentEvents as $ev): ?>
              <tr>
                <td class="font-mono"><a href="/forensics/events/<?= (int) $ev['id'] ?>" class="fw-semibold text-decoration-none"><?= e($ev['event_type']) ?></a></td>
                <td><span class="badge bg-<?= in_array($ev['severity'], ['high', 'critical'], true) ? 'danger' : 'secondary' ?>"><?= e($ev['severity']) ?></span></td>
                <td class="font-mono"><?= e($ev['source_ip']) ?></td>
                <td class="font-mono text-truncate" style="max-width:140px;"><?= e($ev['request_path'] ?? '—') ?></td>
                <td><?= format_date($ev['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Active Incidents</h6>
      <?php foreach (array_slice($incidents, 0, 5) as $inc): ?>
        <a href="/forensics/incidents/<?= (int) $inc['id'] ?>" class="d-block border rounded p-2 mb-2 text-decoration-none text-dark">
          <div class="d-flex justify-content-between small">
            <strong class="font-mono"><?= e($inc['incident_code']) ?></strong>
            <span class="badge bg-<?= $inc['status'] === 'closed' ? 'success' : 'warning text-dark' ?>"><?= e($inc['status']) ?></span>
          </div>
          <div class="small text-truncate"><?= e($inc['title']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="mx-card p-4">
      <h6 class="fw-bold mb-2">Forensic Access Audit Trail</h6>
      <div class="table-responsive">
        <table class="table table-sm small mb-0">
          <thead><tr><th>Investigator</th><th>Action</th><th>Time</th></tr></thead>
          <tbody>
            <?php foreach (array_slice($stats['recent_access'], 0, 5) as $fa): ?>
              <tr>
                <td><?= e($fa['user_name'] ?? 'Admin') ?></td>
                <td class="font-mono"><?= e($fa['action']) ?></td>
                <td><?= format_date($fa['accessed_at'], 'H:i:s') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>


@endsection
