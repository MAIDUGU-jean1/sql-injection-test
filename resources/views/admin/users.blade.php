@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $users @var string $roleFilter @var string $search */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="fw-bold mb-0">User Management</h4>
  <form action="/admin/users" method="get" class="d-flex gap-2">
    <select name="role" class="form-select form-select-sm">
      <option value="">All Roles</option>
      <option value="buyer" <?= $roleFilter === 'buyer' ? 'selected' : '' ?>>Buyers</option>
      <option value="seller" <?= $roleFilter === 'seller' ? 'selected' : '' ?>>Sellers</option>
      <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admins</option>
    </select>
    <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search name/email...">
    <button type="submit" class="btn btn-sm mx-btn-primary">Filter</button>
  </form>
</div>

<div class="mx-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Email</th><th>Roles</th><th>Status</th><th>Last Login</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>#<?= (int) $u['id'] ?></td>
            <td class="fw-semibold"><?= e($u['name']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= e($u['role_slugs'] ?? 'buyer') ?></span></td>
            <td><span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'danger' ?>-subtle text-<?= $u['status'] === 'active' ? 'success' : 'danger' ?>"><?= e($u['status']) ?></span></td>
            <td><?= format_date($u['last_login_at']) ?></td>
            <td class="text-end">
              <form action="/admin/users/<?= (int) $u['id'] ?>/status" method="post" class="d-inline">
                @csrf
                <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                <button type="submit" class="btn btn-sm btn-outline-<?= $u['status'] === 'active' ? 'danger' : 'success' ?>">
                  <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


@endsection
