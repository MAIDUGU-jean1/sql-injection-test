@extends('layouts.auth')
@section('content')
<div class="mx-card p-4">
  <h4 class="fw-bold mb-1">Forgot Password</h4>
  <p class="text-muted small mb-4">Enter your email address to generate a simulated password reset link.</p>

  <form action="/forgot-password" method="post" class="d-grid gap-3">
    @csrf
    <div>
      <label class="form-label small fw-medium">Email Address</label>
      <input type="email" name="email" class="form-control" required placeholder="buyer@marketx.test">
    </div>
    <button type="submit" class="btn mx-btn-primary py-2">Request Reset Link</button>
  </form>

  <?php if (!empty($simulatedToken)): ?>
    <div class="alert alert-info mt-3 small mb-0">
      <strong>Simulated Email Dispatch:</strong><br>
      <a href="/reset-password?token=<?= e($simulatedToken) ?>">Click here to reset password</a>
    </div>
  <?php endif; ?>
</div>


@endsection
