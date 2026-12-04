@extends('layouts.public')
@section('content')
<?php
/** @var array $cart */
?>
<h4 class="fw-bold mb-4">Shopping Cart</h4>

<?php if ($cart['items'] === []): ?>
  <div class="mx-card p-5 text-center">
    <p class="text-muted mb-3">Your shopping cart is currently empty.</p>
    <a href="/products" class="btn mx-btn-primary">Explore Products</a>
  </div>
<?php else: ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="mx-card p-3">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light small">
              <tr><th>Product</th><th>Price</th><th>Qty</th><th>Line Total</th><th></th></tr>
            </thead>
            <tbody>
              <?php foreach ($cart['items'] as $item): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><a href="/products/<?= e($item['slug']) ?>" class="text-dark text-decoration-none"><?= e($item['name']) ?></a></div>
                    <div class="small text-muted">Seller: <?= e($item['store_name']) ?></div>
                  </td>
                  <td><?= format_money($item['unit_price']) ?></td>
                  <td style="width:150px;">
                    <form action="/cart/update" method="post" class="d-flex gap-1">
                      @csrf
                      <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                      <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= (int) $item['stock'] ?>" class="form-control form-control-sm">
                      <button type="submit" class="btn btn-sm btn-outline-secondary">Update</button>
                    </form>
                  </td>
                  <td class="fw-semibold"><?= format_money($item['line_total']) ?></td>
                  <td class="text-end">
                    <form action="/cart/remove" method="post">
                      @csrf
                      <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="mx-card p-4">
        <h6 class="fw-bold mb-3">Order Summary</h6>
        <div class="d-flex justify-content-between small mb-2">
          <span class="text-muted">Subtotal (<?= (int) $cart['count'] ?> items)</span>
          <span><?= format_money($cart['subtotal']) ?></span>
        </div>
        <div class="d-flex justify-content-between small mb-2">
          <span class="text-muted">Estimated Tax (8%)</span>
          <span><?= format_money($cart['tax']) ?></span>
        </div>
        <hr>
        <div class="d-flex justify-content-between fw-bold mb-3">
          <span>Total</span>
          <span><?= format_money($cart['total']) ?></span>
        </div>
        <a href="/checkout" class="btn mx-btn-accent w-100">Proceed to Simulated Checkout</a>
      </div>
    </div>
  </div>
<?php endif; ?>


@endsection
