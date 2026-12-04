@extends('layouts.public')
@section('content')
<?php
/** @var array $cart @var array $loyaltyAccount @var array $savedAddress @var \App\Models\User $currentUser */
?>
<div class="alert alert-info small mb-4">
  <strong>Simulated Payment Environment:</strong> MarketX uses a simulated checkout mechanism for demonstration and training. No real payment card or financial transaction is processed.
</div>

<form action="/checkout" method="post">
  @csrf
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="mx-card p-4 mb-4">
        <h5 class="fw-bold mb-3">Shipping Details</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Recipient Name</label>
            <input type="text" name="recipient_name" class="form-control" required value="<?= e($savedAddress['recipient_name'] ?? $currentUser->name) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= e($savedAddress['phone'] ?? ($currentUser->phone ?? '+1-555-0199')) ?>">
          </div>
          <div class="col-12">
            <label class="form-label small fw-medium">Street Address</label>
            <input type="text" name="address_line1" class="form-control" required value="<?= e($savedAddress['address_line1'] ?? '') ?>" placeholder="742 Evergreen Terrace">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-medium">City</label>
            <input type="text" name="city" class="form-control" required value="<?= e($savedAddress['city'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-medium">Postal Code</label>
            <input type="text" name="postal_code" class="form-control" required value="<?= e($savedAddress['postal_code'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-medium">Country</label>
            <input type="text" name="country" class="form-control" required value="<?= e($savedAddress['country'] ?? 'United States') ?>">
          </div>
        </div>
      </div>

      <div class="mx-card p-4">
        <h5 class="fw-bold mb-3">Simulated Payment &amp; Rewards</h5>
        <div class="mb-3">
          <label class="form-label small fw-medium">Simulated Method</label>
          <select name="payment_method" class="form-select">
            <option value="simulated_card">Simulated Credit/Debit Card (*4242)</option>
            <option value="simulated_wallet">Simulated MarketX Wallet</option>
            <option value="simulated_bank_transfer">Simulated Bank Transfer</option>
          </select>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Promo / Voucher Code</label>
            <input type="text" name="coupon_code" class="form-control" placeholder="e.g. ENG2026 or APEX10">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Redeem Points (Avail: <?= (int) ($loyaltyAccount['points_balance'] ?? 0) ?> pts; 100 pts = $1)</label>
            <input type="number" name="redeem_points" class="form-control" min="0" step="100" max="<?= (int) ($loyaltyAccount['points_balance'] ?? 0) ?>" value="0">
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="mx-card p-4">
        <h5 class="fw-bold mb-3">Order Review</h5>
        <div class="d-grid gap-2 mb-3">
          <?php foreach ($cart['items'] as $item): ?>
            <div class="d-flex justify-content-between small border-bottom pb-2">
              <span><?= e($item['name']) ?> × <?= (int) $item['quantity'] ?></span>
              <span class="fw-semibold"><?= format_money($item['line_total']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="d-flex justify-content-between small mb-1">
          <span class="text-muted">Subtotal</span>
          <span><?= format_money($cart['subtotal']) ?></span>
        </div>
        <div class="d-flex justify-content-between small mb-2">
          <span class="text-muted">Estimated Tax (8%)</span>
          <span><?= format_money($cart['tax']) ?></span>
        </div>
        <hr>
        <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
          <span>Estimated Total</span>
          <span><?= format_money($cart['total']) ?></span>
        </div>
        <button type="submit" class="btn mx-btn-accent w-100 py-2">Place Simulated Order</button>
      </div>
    </div>
  </div>
</form>


@endsection
