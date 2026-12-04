@extends('layouts.dashboard')
@section('content')
<?php
/** @var array<string, string> $settings */
?>
<h4 class="fw-bold mb-4">Platform Configuration</h4>
<div class="mx-card p-4">
  <form action="/super-admin/settings" method="post" class="row g-3">
    @csrf
    <div class="col-md-6"><label class="form-label small fw-medium">Site Name</label><input type="text" name="site_name" class="form-control" value="<?= e($settings['site_name'] ?? 'MarketX') ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-medium">Tagline</label><input type="text" name="site_tagline" class="form-control" value="<?= e($settings['site_tagline'] ?? '') ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-medium">Default Commission (%)</label><input type="number" step="0.1" name="default_commission_rate" class="form-control" value="<?= e($settings['default_commission_rate'] ?? '8.50') ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-medium">Simulated Tax Rate (%)</label><input type="number" step="0.1" name="tax_rate_percent" class="form-control" value="<?= e($settings['tax_rate_percent'] ?? '8.00') ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-medium">Max Login Attempts Threshold</label><input type="number" name="max_login_attempts" class="form-control" value="<?= e($settings['max_login_attempts'] ?? '5') ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-medium">Points Per Dollar</label><input type="number" name="points_per_dollar" class="form-control" value="<?= e($settings['points_per_dollar'] ?? '1') ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-medium">Referral Bonus Points</label><input type="number" name="referral_bonus_points" class="form-control" value="<?= e($settings['referral_bonus_points'] ?? '250') ?>"></div>
    <div class="col-12"><button type="submit" class="btn mx-btn-primary">Save Settings</button></div>
  </form>
</div>


@endsection
