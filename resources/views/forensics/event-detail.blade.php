@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $event @var array $incidents */
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Security Event #<?= (int) $event['id'] ?> — <span class="font-mono"><?= e($event['event_type']) ?></span></h4>
    <div class="small text-muted">Captured <?= format_date($event['created_at']) ?> UTC</div>
  </div>
  <span class="badge bg-<?= in_array($event['severity'], ['high', 'critical'], true) ? 'danger' : 'secondary' ?> fs-6 text-uppercase"><?= e($event['severity']) ?></span>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Forensic Event Attributes</h6>
      <table class="table table-sm small mb-0">
        <tbody>
          <tr><th style="width:180px;">Description</th><td><?= e($event['event_description']) ?></td></tr>
          <tr><th>Account Involved</th><td><?= e($event['user_name'] ?? 'Unauthenticated') ?> (<?= e($event['user_email'] ?? 'N/A') ?>)</td></tr>
          <tr><th>Source IP</th><td class="font-mono"><?= e($event['source_ip']) ?></td></tr>
          <tr><th>User Agent</th><td class="font-mono"><?= e($event['user_agent'] ?? '—') ?></td></tr>
          <tr><th>Targeted Endpoint</th><td class="font-mono"><?= e(($event['request_method'] ?? '') . ' ' . ($event['request_path'] ?? '—')) ?></td></tr>
          <tr><th>Object Type / ID</th><td class="font-mono"><?= e(($event['object_type'] ?? '—') . ' / ' . ($event['object_id'] ?? '—')) ?></td></tr>
          <tr><th>Payload Excerpt</th><td><pre class="mx-code-box mb-0 py-2"><code><?= e($event['payload_excerpt'] ?? 'None') ?></code></pre></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Triage Status</h6>
      <form action="/forensics/events/<?= (int) $event['id'] ?>/status" method="post" class="d-grid gap-2">
        @csrf
        <select name="investigation_status" class="form-select form-select-sm">
          <?php foreach (['unreviewed', 'investigating', 'confirmed_incident', 'benign', 'resolved'] as $st): ?>
            <option value="<?= $st ?>" <?= $event['investigation_status'] === $st ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $st)) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm mx-btn-primary">Update Status</button>
      </form>
    </div>

    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Attach to Security Incident</h6>
      <?php if ($incidents === []): ?>
        <p class="small text-muted">No incidents created yet. <a href="/forensics/incidents">Open one first</a>.</p>
      <?php else: ?>
        <?php foreach ($incidents as $inc): ?>
          <form action="/forensics/incidents/<?= (int) $inc['id'] ?>/attach" method="post" class="border rounded p-2 mb-2">
            @csrf
            <input type="hidden" name="security_event_id" value="<?= (int) $event['id'] ?>">
            <div class="small fw-semibold font-mono"><?= e($inc['incident_code']) ?></div>
            <div class="small text-muted text-truncate mb-2"><?= e($inc['title']) ?></div>
            <input type="text" name="evidence_summary" class="form-control form-control-sm mb-2" placeholder="Evidence note...">
            <button type="submit" class="btn btn-sm mx-btn-accent w-100">Link to This Case</button>
          </form>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>


@endsection
