@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $orders */
?>
<h4 class="fw-bold mb-3">Marketplace Orders &amp; Simulated Transactions</h4>
<div class="mx-card p-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light"><tr><th>Order Ref</th><th>Buyer</th><th>Tx Reference (Simulated)</th><th>Method</th><th>Status</th><th>Total</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td class="font-mono fw-semibold"><?= e($o['order_reference']) ?></td>
            <td><?= e($o['buyer_name']) ?></td>
            <td class="font-mono"><?= e($o['transaction_reference'] ?? '—') ?></td>
            <td><?= e($o['payment_method'] ?? 'simulated') ?></td>
            <td><span class="badge bg-primary-subtle text-primary"><?= e($o['status']) ?></span></td>
            <td class="fw-semibold"><?= format_money($o['total_amount']) ?></td>
            <td><?= format_date($o['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>


@endsection
