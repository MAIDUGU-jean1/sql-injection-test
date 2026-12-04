@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $customers */
?>
<h4 class="fw-bold mb-3">Storefront Customers</h4>
<div class="mx-card p-3">
  <table class="table table-sm small align-middle mb-0">
    <thead class="table-light"><tr><th>Customer</th><th>Email</th><th>Orders</th><th>Total Spend</th><th>Last Order</th></tr></thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td class="fw-semibold"><?= e($c['name']) ?></td>
          <td><?= e($c['email']) ?></td>
          <td><?= (int) $c['orders_count'] ?></td>
          <td class="fw-semibold"><?= format_money($c['total_spent']) ?></td>
          <td><?= format_date($c['last_order_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


@endsection
