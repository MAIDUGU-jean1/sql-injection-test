@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $incidents */
?>
<h4 class="fw-bold mb-4">Security Incident Management</h4>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Open New Incident</h6>
      <form action="/forensics/incidents/create" method="post" class="d-grid gap-3">
        @csrf
        <div><label class="form-label small fw-medium">Incident Title</label><input type="text" name="title" class="form-control" required placeholder="e.g. SQLi Reconnaissance Probe"></div>
        <div>
          <label class="form-label small fw-medium">Severity</label>
          <select name="severity" class="form-select">
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
            <option value="critical">Critical</option>
          </select>
        </div>
        <div><label class="form-label small fw-medium">Initial Summary</label><textarea name="summary" rows="4" class="form-control" required placeholder="What happened and why was this case opened?"></textarea></div>
        <button type="submit" class="btn mx-btn-primary">Open Security Incident</button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="mx-card p-3">
      <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
          <thead class="table-light"><tr><th>Code</th><th>Title</th><th>Severity</th><th>Status</th><th>Evidence</th><th>Opened</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($incidents as $inc): ?>
              <tr>
                <td class="font-mono fw-bold"><?= e($inc['incident_code']) ?></td>
                <td><?= e($inc['title']) ?></td>
                <td><span class="badge bg-<?= in_array($inc['severity'], ['high', 'critical'], true) ? 'danger' : 'secondary' ?>"><?= e($inc['severity']) ?></span></td>
                <td><span class="badge bg-<?= $inc['status'] === 'closed' ? 'success' : 'warning text-dark' ?>"><?= e($inc['status']) ?></span></td>
                <td><?= (int) $inc['evidence_count'] ?> events</td>
                <td><?= format_date($inc['opened_at']) ?></td>
                <td class="text-end"><a href="/forensics/incidents/<?= (int) $inc['id'] ?>" class="btn btn-sm btn-outline-dark">Investigate</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>


@endsection
