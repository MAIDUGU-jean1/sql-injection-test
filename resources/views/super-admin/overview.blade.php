@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $summary @var array $forensics */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">Super Administrator Owner Console</h4>
    <p class="text-muted small mb-0">Full platform governance, RBAC permissions, security posture, backups, and forensics.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="/super-admin/export-report" class="btn btn-sm btn-outline-dark">Export System Report (JSON)</a>
    <a href="/super-admin/backups" class="btn btn-sm mx-btn-accent">Manage Backups</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Platform Revenue</div><div class="mx-stat-value"><?= format_money($summary['total_revenue']) ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Total Accounts</div><div class="mx-stat-value"><?= (int) $summary['total_users'] ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Open Forensic Incidents</div><div class="mx-stat-value text-danger"><?= (int) $forensics['open_incidents'] ?></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="mx-stat-card"><div class="mx-stat-label">Evidence Exports</div><div class="mx-stat-value"><?= (int) $forensics['exports_count'] ?></div></div></div>
</div>

<div class="row g-4">
  <div class="col-md-4">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-2">Governance Controls</h6>
      <div class="d-grid gap-2 small">
        <a href="/super-admin/admins" class="btn btn-sm btn-outline-dark text-start">Create &amp; Manage Administrators</a>
        <a href="/super-admin/roles" class="btn btn-sm btn-outline-dark text-start">Configure Roles &amp; Permissions</a>
        <a href="/super-admin/settings" class="btn btn-sm btn-outline-dark text-start">Edit Platform Settings</a>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-2">Security &amp; Forensics</h6>
      <div class="d-grid gap-2 small">
        <a href="/super-admin/security" class="btn btn-sm btn-outline-dark text-start">Inspect Environment &amp; Lab Flags</a>
        <a href="/forensics" class="btn btn-sm btn-outline-dark text-start">Open Forensics Center</a>
        <a href="/lab" class="btn btn-sm btn-outline-warning text-dark text-start">Launch Security Laboratory</a>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-2">Resilience &amp; Auditing</h6>
      <p class="small text-muted mb-3">Generate full SQL database snapshots with SHA-256 checksums or export live platform metrics.</p>
      <form action="/super-admin/backups/create" method="post">
        @csrf
        <button type="submit" class="btn btn-sm mx-btn-primary w-100">Create SQL Backup Now</button>
      </form>
    </div>
  </div>
</div>


@endsection
