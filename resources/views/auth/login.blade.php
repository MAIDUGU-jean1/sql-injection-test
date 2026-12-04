@extends('layouts.auth')
@section('content')
<div class="mx-card p-4">
  <h4 class="fw-bold mb-1">Sign in to MarketX</h4>
  <p class="text-muted small mb-4">Access your buyer, seller, admin, or security lab workspace.</p>

  <form action="/login" method="post" class="d-grid gap-3">
    @csrf
    <input type="hidden" name="redirect" value="<?= e($redirect ?? '') ?>">
    <div>
      <label class="form-label small fw-medium">Email Address</label>
      <input type="email" name="email" class="form-control" required placeholder="buyer@marketx.test">
    </div>
    <div>
      <div class="d-flex justify-content-between">
        <label class="form-label small fw-medium">Password</label>
        <a href="/forgot-password" class="small text-decoration-none">Forgot password?</a>
      </div>
      <input type="password" name="password" class="form-control" required placeholder="••••••••">
    </div>
    <button type="submit" class="btn mx-btn-primary py-2">Sign In</button>
  </form>

  <div class="mt-4 pt-3 border-top">
    <div class="small fw-semibold text-muted mb-2">Seeded Lab Demo Credentials:</div>
    <div class="small bg-light p-2 rounded border font-mono" style="font-size:0.76rem;">
      <div>Buyer: buyer@marketx.test / MarketX@Buyer2026!</div>
      <div>Seller: seller@marketx.test / MarketX@Seller2026!</div>
      <div>Admin: admin@marketx.test / MarketX@Admin2026!</div>
      <div>Super Admin: superadmin@marketx.test / MarketX@Super2026!</div>
    </div>
  </div>

  <div class="text-center mt-3 small">
    New to MarketX? <a href="/register" class="fw-semibold text-decoration-none">Create an account</a>
  </div>
</div>


@endsection
