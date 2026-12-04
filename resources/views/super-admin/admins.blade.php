@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $admins */
?>
<h4 class="fw-bold mb-4">Administrator Account Management</h4>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Create New Administrator</h6>
      <form action="/super-admin/admins/create" method="post" class="d-grid gap-3">
        @csrf
        <div><label class="form-label small fw-medium">Full Name</label><input type="text" name="name" class="form-control" required></div>
        <div><label class="form-label small fw-medium">Email</label><input type="email" name="email" class="form-control" required></div>
        <div><label class="form-label small fw-medium">Password</label><input type="password" name="password" class="form-control" required minlength="8"></div>
        <button type="submit" class="btn mx-btn-primary">Create Administrator</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="mx-card p-3">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Action</th></tr></thead>
        <tbody>
          <?php foreach ($admins as $a): ?>
            <tr>
              <td class="fw-semibold"><?= e($a['name']) ?></td>
              <td><?= e($a['email']) ?></td>
              <td><span class="badge bg-dark"><?= e($a['role_slugs']) ?></span></td>
              <td><span class="badge bg-<?= $a['status'] === 'active' ? 'success' : 'danger' ?>-subtle text-<?= $a['status'] === 'active' ? 'success' : 'danger' ?>"><?= e($a['status']) ?></span></td>
              <td class="text-end">
                <?php if (!str_contains((string) $a['role_slugs'], 'super_admin')): ?>
                  <form action="/super-admin/admins/<?= (int) $a['id'] ?>/status" method="post" class="d-inline">
                    @csrf
                    <input type="hidden" name="status" value="<?= $a['status'] === 'active' ? 'suspended' : 'active' ?>">
                    <button type="submit" class="btn btn-sm btn-outline-<?= $a['status'] === 'active' ? 'danger' : 'success' ?>">
                      <?= $a['status'] === 'active' ? 'Suspend' : 'Reactivate' ?>
                    </button>
                  </form>
                <?php else: ?>
                  <span class="text-muted">Owner</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


@endsection
