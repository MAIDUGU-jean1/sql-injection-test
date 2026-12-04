@extends('layouts.public')
@section('content')
<div class="mx-card p-4 p-lg-5">
  <h3 class="fw-bold mb-3">Privacy Policy</h3>
  <p class="small text-muted">Last updated: <?= date('F Y') ?></p>
  <p class="text-secondary small">MarketX processes account profile, order history, and security audit telemetry strictly to operate the marketplace and authorized forensic monitoring features. Passwords are stored exclusively using <code>password_hash()</code>. All payment records are simulated for demonstration and educational use. No real payment card numbers are collected or transmitted.</p>
</div>


@endsection
