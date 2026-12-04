@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $campaigns */
?>
<h4 class="fw-bold mb-4">Promotional Campaigns</h4>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Launch Campaign</h6>
      <form action="/admin/campaigns/create" method="post" class="d-grid gap-3">
        @csrf
        <div><label class="form-label small fw-medium">Title</label><input type="text" name="title" class="form-control" required></div>
        <div><label class="form-label small fw-medium">Promo Code</label><input type="text" name="code" class="form-control" required placeholder="CYBER20"></div>
        <div><label class="form-label small fw-medium">Discount %</label><input type="number" step="0.5" min="1" max="75" name="discount_percent" class="form-control" required></div>
        <div><label class="form-label small fw-medium">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
        <button type="submit" class="btn mx-btn-primary">Launch</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="mx-card p-3">
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th>Title</th><th>Code</th><th>Discount</th><th>Ends</th></tr></thead>
        <tbody>
          <?php foreach ($campaigns as $c): ?>
            <tr>
              <td class="fw-semibold"><?= e($c['title']) ?></td>
              <td class="font-mono fw-bold"><?= e($c['code']) ?></td>
              <td><?= e($c['discount_percent']) ?>%</td>
              <td><?= format_date($c['ends_at'], 'M j, Y') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


@endsection
