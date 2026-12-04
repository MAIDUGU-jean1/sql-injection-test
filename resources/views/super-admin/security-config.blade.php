@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $secConfig @var string $appEnv @var bool $labFlag */
?>
<h4 class="fw-bold mb-4">Security &amp; Environment Separation</h4>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-3">Active Runtime Posture</h6>
      <table class="table table-sm small mb-0">
        <tbody>
          <tr><th>APP_ENV</th><td class="font-mono fw-bold"><?= e($appEnv) ?></td></tr>
          <tr><th>LAB_ENABLED (.env)</th><td class="font-mono"><?= $labFlag ? 'true' : 'false' ?></td></tr>
          <tr><th>Effective Lab Status</th><td><span class="badge bg-<?= $secConfig['lab_enabled'] ? 'warning text-dark' : 'success' ?>"><?= $secConfig['lab_enabled'] ? 'ACTIVE (Training Only)' : 'DISABLED (Protected)' ?></span></td></tr>
          <tr><th>Session HttpOnly</th><td class="font-mono"><?= $secConfig['session']['httponly'] ? 'true' : 'false' ?></td></tr>
          <tr><th>Session SameSite</th><td class="font-mono"><?= e($secConfig['session']['samesite']) ?></td></tr>
          <tr><th>Session Secure Cookie</th><td class="font-mono"><?= $secConfig['session']['secure'] ? 'true' : 'false' ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="mx-card p-4 h-100">
      <h6 class="fw-bold mb-3">Enforced Security Headers</h6>
      <table class="table table-sm small mb-3">
        <tbody>
          <?php foreach ($secConfig['headers'] as $h => $v): ?>
            <tr><th class="font-mono"><?= e($h) ?></th><td class="font-mono"><?= e($v) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="alert alert-secondary small mb-0">
        To switch to <strong>Protected Deployment</strong>, set <code>APP_ENV=production</code> and <code>LAB_ENABLED=false</code> in <code>.env</code>.
      </div>
    </div>
  </div>
</div>


@endsection
