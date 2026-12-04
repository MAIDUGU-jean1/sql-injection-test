@extends('layouts.dashboard')
@section('content')
<?php
/** @var array $order */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1 font-mono"><?= e($order['order_reference']) ?></h4>
    <div class="small text-muted">Placed <?= format_date($order['created_at']) ?> • Payment Ref: <code><?= e($order['transaction_reference'] ?? 'SIMULATED') ?></code></div>
  </div>
  <div class="d-flex gap-2">
    <span class="badge bg-dark fs-6 text-uppercase align-self-center"><?= e($order['status']) ?></span>
    <?php if (in_array($order['status'], ['pending', 'paid'], true)): ?>
      <form action="/buyer/orders/<?= (int) $order['id'] ?>/cancel" method="post" data-confirm="Cancel this order and issue a simulated refund?">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel Order</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="mx-card p-4 mb-4">
      <h6 class="fw-bold mb-3">Ordered Items</h6>
      <div class="table-responsive">
        <table class="table align-middle small mb-0">
          <thead class="table-light"><tr><th>Product</th><th>Seller</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead>
          <tbody>
            <?php foreach ($order['items'] as $item): ?>
              <tr>
                <td><a href="/products/<?= e($item['product_slug']) ?>" class="fw-semibold text-dark text-decoration-none"><?= e($item['product_name_snapshot']) ?></a></td>
                <td><?= e($item['store_name']) ?></td>
                <td><?= (int) $item['quantity'] ?></td>
                <td><?= format_money($item['unit_price']) ?></td>
                <td class="fw-semibold"><?= format_money($item['line_total']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="mx-card p-4">
      <h6 class="fw-bold mb-3">Order Status Timeline</h6>
      <div class="mx-timeline">
        <?php foreach ($order['history'] as $h): ?>
          <div class="mx-timeline-item small">
            <div class="fw-semibold text-uppercase"><?= e($h['new_status']) ?></div>
            <div class="text-muted"><?= e($h['note'] ?? '') ?></div>
            <div class="text-secondary" style="font-size:0.75rem;"><?= format_date($h['created_at']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="mx-card p-4 mb-3">
      <h6 class="fw-bold mb-2">Totals (Simulated)</h6>
      <div class="d-flex justify-content-between small mb-1"><span>Subtotal</span><span><?= format_money($order['subtotal']) ?></span></div>
      <div class="d-flex justify-content-between small mb-1"><span>Discount</span><span>-<?= format_money($order['discount_amount']) ?></span></div>
      <div class="d-flex justify-content-between small mb-2"><span>Tax</span><span><?= format_money($order['tax_amount']) ?></span></div>
      <hr>
      <div class="d-flex justify-content-between fw-bold"><span>Total Paid</span><span><?= format_money($order['total_amount']) ?></span></div>
      <div class="small text-success mt-2">Earned <?= (int) $order['loyalty_points_earned'] ?> loyalty points</div>
    </div>
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-2">Shipping Destination</h6>
      <p class="small text-muted mb-0"><?= e($order['shipping_snapshot']) ?></p>
    </div>
  </div>
</div>


@endsection
