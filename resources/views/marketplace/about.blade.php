@extends('layouts.public')
@section('content')
<div class="mx-card p-4 p-lg-5">
  <h3 class="fw-bold mb-3">About MarketX</h3>
  <p class="text-secondary">
    <strong>MarketX</strong> is a dual-purpose engineering platform: a commercial multi-vendor marketplace built with clean Pure PHP 8.2+ architecture, paired with an isolated web application security and digital forensics training laboratory.
  </p>
  <div class="row g-4 mt-2">
    <div class="col-md-4">
      <h6 class="fw-bold">Secure Marketplace</h6>
      <p class="small text-muted">Uses PDO prepared statements, CSRF synchronizer tokens, role-based access control, transactional checkout, and hardened file upload validation.</p>
    </div>
    <div class="col-md-4">
      <h6 class="fw-bold">Isolated Security Lab</h6>
      <p class="small text-muted">Dedicated synthetic database (<code>marketx_lab</code>) and non-executable sandboxes let learners compare vulnerable and remediated implementations side by side.</p>
    </div>
    <div class="col-md-4">
      <h6 class="fw-bold">Digital Forensics Center</h6>
      <p class="small text-muted">Captures structured authentication, access-denied, and suspicious-input telemetry with incident timelines and SHA-256 evidence exports.</p>
    </div>
  </div>
</div>


@endsection
