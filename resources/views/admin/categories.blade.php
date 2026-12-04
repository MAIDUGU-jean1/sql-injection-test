@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $categories */
?>
<h4 class="fw-bold mb-4">Product Categories</h4>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Add Category</h6>
      <form action="/admin/categories/create" method="post" class="d-grid gap-3">
        @csrf
        <div><label class="form-label small fw-medium">Name</label><input type="text" name="name" class="form-control" required></div>
        <div><label class="form-label small fw-medium">Lucide Icon</label><input type="text" name="icon" class="form-control" value="tag"></div>
        <div><label class="form-label small fw-medium">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
        <button type="submit" class="btn mx-btn-primary">Create Category</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="mx-card p-3">
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Name</th><th>Slug</th><th>Description</th></tr></thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr><td class="fw-semibold"><?= e($c['name']) ?></td><td class="font-mono"><?= e($c['slug']) ?></td><td><?= e($c['description'] ?? '') ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


@endsection
