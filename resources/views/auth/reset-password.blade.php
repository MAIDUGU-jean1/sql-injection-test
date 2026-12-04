@extends('layouts.auth')
@section('content')
<div class="mx-card p-4">
  <h4 class="fw-bold mb-1">Set New Password</h4>
  <p class="text-muted small mb-4">Choose a strong password (minimum 8 chars, uppercase, lowercase, and number).</p>

  <form action="/reset-password" method="post" class="d-grid gap-3">
    @csrf
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
    <div>
      <label class="form-label small fw-medium">New Password</label>
      <input type="password" name="password" class="form-control" required minlength="8">
    </div>
    <div>
      <label class="form-label small fw-medium">Confirm New Password</label>
      <input type="password" name="password_confirm" class="form-control" required minlength="8">
    </div>
    <button type="submit" class="btn mx-btn-primary py-2">Update Password</button>
  </form>
</div>


@endsection
