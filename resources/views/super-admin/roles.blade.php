@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $roles @var array $allPermissions */
?>
<h4 class="fw-bold mb-4">Roles &amp; Permissions Matrix</h4>
<div class="row g-4">
  <?php foreach ($roles as $role): ?>
    <?php $assignedIds = array_map(static fn(array $p): int => (int) $p['id'], $role['permissions']); ?>
    <div class="col-lg-6">
      <div class="mx-card p-4 h-100">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-bold mb-0"><?= e($role['name']) ?> (<code><?= e($role['slug']) ?></code>)</h6>
          <span class="badge bg-light text-dark border"><?= count($assignedIds) ?> permissions</span>
        </div>
        <p class="small text-muted mb-3"><?= e($role['description'] ?? '') ?></p>

        <form action="/super-admin/roles/<?= (int) $role['id'] ?>/permissions" method="post">
          @csrf
          <div class="row g-1 small mb-3" style="max-height:240px;overflow-y:auto;">
            <?php foreach ($allPermissions as $perm): ?>
              <div class="col-12">
                <label class="form-check-label d-flex align-items-center gap-2">
                  <input type="checkbox" class="form-check-input" name="permission_ids[]" value="<?= (int) $perm['id'] ?>"
                    <?= in_array((int) $perm['id'], $assignedIds, true) ? 'checked' : '' ?>
                    <?= (int) $role['id'] === 1 ? 'disabled' : '' ?>>
                  <span><?= e($perm['name']) ?> <code class="text-muted">(<?= e($perm['slug']) ?>)</code></span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if ((int) $role['id'] !== 1): ?>
            <button type="submit" class="btn btn-sm mx-btn-primary">Save Role Permissions</button>
          <?php else: ?>
            <span class="small text-muted">Super Admin always retains all platform permissions.</span>
          <?php endif; ?>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>


@endsection
