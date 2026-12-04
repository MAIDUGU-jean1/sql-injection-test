@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $orders */
?>
<h4 class="fw-bold mb-3">Incoming Storefront Orders</h4>
<div class="mx-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light"><tr><th>Order Ref</th><th>Buyer</th><th>Units</th><th>Store Subtotal</th><th>Status</th><th>Date</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td class="font-mono fw-semibold"><?= e($o['order_reference']) ?></td>
            <td><?= e($o['buyer_name']) ?></td>
            <td><?= (int) $o['total_qty'] ?></td>
            <td class="fw-semibold"><?= format_money($o['seller_subtotal']) ?></td>
            <td><span class="badge bg-primary-subtle text-primary text-uppercase"><?= e($o['status']) ?></span></td>
            <td><?= format_date($o['created_at']) ?></td>
            <td class="text-end"><a href="/seller/orders/<?= (int) $o['id'] ?>" class="btn btn-sm btn-outline-dark">Fulfill</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


@endsection
