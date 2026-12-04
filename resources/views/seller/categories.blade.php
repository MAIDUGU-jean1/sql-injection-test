@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $categories */
?>
<h4 class="fw-bold mb-3">Available Marketplace Categories</h4>
<div class="mx-card p-3">
  <table class="table table-sm small align-middle mb-0">
    <thead class="table-light"><tr><th>Category</th><th>Slug</th><th>Description</th><th>Active Products</th></tr></thead>
    <tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td class="fw-semibold"><?= e($c['name']) ?></td>
          <td class="font-mono"><?= e($c['slug']) ?></td>
          <td class="text-muted"><?= e($c['description'] ?? '') ?></td>
          <td><?= (int) $c['product_count'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


@endsection
