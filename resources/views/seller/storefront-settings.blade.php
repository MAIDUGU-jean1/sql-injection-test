@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $store */
?>
<h4 class="fw-bold mb-4">Storefront Business Settings</h4>
<div class="mx-card p-4">
  <form action="/seller/storefront" method="post" class="row g-3">
    @csrf
    <div class="col-md-6"><label class="form-label small fw-medium">Storefront Name</label><input type="text" name="store_name" class="form-control" required value="<?= e($store['store_name'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-medium">Tagline</label><input type="text" name="tagline" class="form-control" value="<?= e($store['tagline'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-medium">Business Email</label><input type="email" name="business_email" class="form-control" value="<?= e($store['business_email'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-medium">Business Phone</label><input type="text" name="business_phone" class="form-control" value="<?= e($store['business_phone'] ?? '') ?>"></div>
    <div class="col-12"><label class="form-label small fw-medium">Business Address</label><input type="text" name="business_address" class="form-control" value="<?= e($store['business_address'] ?? '') ?>"></div>
    <div class="col-12"><label class="form-label small fw-medium">Storefront Description</label><textarea name="description" rows="4" class="form-control"><?= e($store['description'] ?? '') ?></textarea></div>
    <div class="col-12"><button type="submit" class="btn mx-btn-primary">Save Storefront Settings</button></div>
  </form>
</div>


@endsection
