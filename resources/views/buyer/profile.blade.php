@extends('layouts.dashboard')
@section('content')
<?php
/** @var \App\Models\User $currentUser @var array $sessions */
?>
<h4 class="fw-bold mb-4">Profile &amp; Account Security</h4>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Profile Details</h6>
      <form action="/account/profile" method="post" class="d-grid gap-3">
        @csrf
        <div>
          <label class="form-label small fw-medium">Full Name</label>
          <input type="text" name="name" class="form-control" value="<?= e($currentUser->name) ?>" required>
        </div>
        <div>
          <label class="form-label small fw-medium">Email</label>
          <input type="email" class="form-control" value="<?= e($currentUser->email) ?>" disabled>
        </div>
        <div>
          <label class="form-label small fw-medium">Phone</label>
          <input type="text" name="phone" class="form-control" value="<?= e($currentUser->phone ?? '') ?>">
        </div>
        <div>
          <label class="form-label small fw-medium">Bio</label>
          <textarea name="bio" rows="3" class="form-control"><?= e($currentUser->bio ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn mx-btn-primary">Save Profile</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Change Password</h6>
      <form action="/account/password" method="post" class="d-grid gap-3">
        @csrf
        <div>
          <label class="form-label small fw-medium">Current Password</label>
          <input type="password" name="current_password" class="form-control" required>
        </div>
        <div>
          <label class="form-label small fw-medium">New Password</label>
          <input type="password" name="new_password" class="form-control" required minlength="8">
        </div>
        <div>
          <label class="form-label small fw-medium">Confirm New Password</label>
          <input type="password" name="new_password_confirm" class="form-control" required minlength="8">
        </div>
        <button type="submit" class="btn mx-btn-accent">Update Password</button>
      </form>
    </div>

    <div class="mx-card p-4">
      <h6 class="fw-bold mb-2">Active Sessions</h6>
      <div class="table-responsive">
        <table class="table table-sm small mb-0">
          <thead><tr><th>IP Address</th><th>Started</th><th>Last Activity</th></tr></thead>
          <tbody>
            <?php foreach ($sessions as $s): ?>
              <tr>
                <td class="font-mono"><?= e($s['ip_address']) ?></td>
                <td><?= format_date($s['created_at']) ?></td>
                <td><?= format_date($s['last_activity_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>


@endsection
