@extends('layouts.auth')
@section('content')
<div class="mx-card p-4">
  <h4 class="fw-bold mb-1">Create your MarketX Account</h4>
  <p class="text-muted small mb-4">Join as a buyer or apply to open a verified seller storefront.</p>

  <form action="/register" method="post" class="d-grid gap-3">
    @csrf
    <div>
      <label class="form-label small fw-medium">Account Type</label>
      <select name="account_type" id="mxAccountType" class="form-select">
        <option value="buyer">Buyer Account (Shop, Track Orders & Earn Rewards)</option>
        <option value="seller">Seller Account (Open a Storefront & Sell Products)</option>
      </select>
    </div>
    <div id="mxStoreNameGroup" style="display:none;">
      <label class="form-label small fw-medium">Storefront Business Name</label>
      <input type="text" name="store_name" class="form-control" placeholder="e.g. Meridian Hardware">
    </div>
    <div>
      <label class="form-label small fw-medium">Full Name</label>
      <input type="text" name="name" class="form-control" required placeholder="Alex Rivera">
    </div>
    <div>
      <label class="form-label small fw-medium">Email Address</label>
      <input type="email" name="email" class="form-control" required placeholder="alex@example.com">
    </div>
    <div class="row g-2">
      <div class="col-md-6">
        <label class="form-label small fw-medium">Password</label>
        <input type="password" name="password" class="form-control" required minlength="8" placeholder="Min 8 chars, upper+digit">
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-medium">Confirm Password</label>
        <input type="password" name="password_confirm" class="form-control" required minlength="8">
      </div>
    </div>
    <div>
      <label class="form-label small fw-medium">Referral Code (Optional)</label>
      <input type="text" name="referral_code" class="form-control" value="<?= e($referralCode ?? '') ?>" placeholder="e.g. MX-BUYER-2026">
    </div>
    <button type="submit" class="btn mx-btn-accent py-2">Create Account</button>
  </form>

  <div class="text-center mt-3 small">
    Already registered? <a href="/login" class="fw-semibold text-decoration-none">Sign in</a>
  </div>
</div>
<script>
document.getElementById('mxAccountType')?.addEventListener('change', function () {
  document.getElementById('mxStoreNameGroup').style.display = this.value === 'seller' ? 'block' : 'none';
});
</script>


@endsection
