<?php
declare(strict_types=1);
/** @var array $product @var array $relatedProducts @var \App\Models\User|null $currentUser @var callable $renderPartial */
$hasDiscount = !empty($product['discount_price']) && (float) $product['discount_price'] < (float) $product['price'];
$effective = $hasDiscount ? (float) $product['discount_price'] : (float) $product['price'];
?>
<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="/" class="text-decoration-none">Home</a></li>
    <li class="breadcrumb-item"><a href="/products?category=<?= e($product['category_slug']) ?>" class="text-decoration-none"><?= e($product['category_name']) ?></a></li>
    <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
  </ol>
</nav>

<div class="row g-4 mb-5">
  <div class="col-lg-5">
    <div class="mx-card p-4 text-center bg-light">
      <img src="<?= e($product['primary_image'] ?: '/assets/images/placeholders/prod-keyboard.svg') ?>" alt="<?= e($product['name']) ?>" class="img-fluid" style="max-height:300px;">
    </div>
  </div>
  <div class="col-lg-7">
    <div class="mx-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="badge bg-light text-dark border"><?= e($product['category_name']) ?></span>
        <span class="small text-muted">SKU: <?= e($product['sku'] ?? 'N/A') ?></span>
      </div>
      <h3 class="fw-bold mb-2"><?= e($product['name']) ?></h3>
      <div class="small text-muted mb-3">
        Sold by <a href="/store/<?= e($product['store_slug']) ?>" class="fw-semibold text-decoration-none"><?= e($product['store_name']) ?></a>
        <span class="mx-2">•</span>
        <span class="text-warning fw-semibold"><?= number_format((float) $product['rating_avg'], 1) ?> ★</span>
        <span class="mx-2">•</span>
        <span><?= (int) $product['sales_count'] ?> sold</span>
      </div>

      <div class="mb-3">
        <span class="fs-3 fw-bold text-dark"><?= format_money($effective) ?></span>
        <?php if ($hasDiscount): ?>
          <span class="text-muted text-decoration-line-through ms-2"><?= format_money($product['price']) ?></span>
        <?php endif; ?>
      </div>

      <p class="text-secondary mb-3"><?= nl2br(e($product['description'])) ?></p>

      <div class="mb-3 small">
        <?php if ((int) $product['quantity'] > 0): ?>
          <span class="badge bg-success-subtle text-success">In Stock (<?= (int) $product['quantity'] ?> available)</span>
        <?php else: ?>
          <span class="badge bg-danger-subtle text-danger">Out of Stock</span>
        <?php endif; ?>
      </div>

      <div class="d-flex flex-wrap gap-2 mb-4">
        <form action="/cart/add" method="post" class="d-flex gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
          <input type="number" name="quantity" value="1" min="1" max="<?= max(1, (int) $product['quantity']) ?>" class="form-control" style="width:90px;">
          <button type="submit" class="btn mx-btn-accent px-4" <?= (int) $product['quantity'] <= 0 ? 'disabled' : '' ?>>Add to Cart</button>
        </form>

        <?php if ($currentUser !== null): ?>
          <form action="/buyer/wishlist/toggle" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button type="submit" class="btn btn-outline-secondary">Save to Wishlist</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($currentUser !== null && (int) $product['seller_user_id'] !== $currentUser->id): ?>
        <div class="border-top pt-3">
          <h6 class="fw-semibold small mb-2">Message Seller About This Product</h6>
          <form action="/messages/start" method="post" class="d-flex gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="recipient_id" value="<?= (int) $product['seller_user_id'] ?>">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="subject" value="Inquiry: <?= e($product['name']) ?>">
            <input type="text" name="message" class="form-control form-control-sm" placeholder="Ask about specs, shipping, or compatibility..." required>
            <button type="submit" class="btn btn-sm mx-btn-primary text-nowrap">Send Message</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Customer Reviews -->
<div class="row g-4 mb-5">
  <div class="col-lg-7">
    <div class="mx-card p-4">
      <h5 class="fw-bold mb-3">Verified Buyer Reviews (<?= count($product['reviews']) ?>)</h5>
      <?php if ($product['reviews'] === []): ?>
        <p class="text-muted small mb-0">No reviews yet for this product.</p>
      <?php else: ?>
        <div class="d-grid gap-3">
          <?php foreach ($product['reviews'] as $rev): ?>
            <div class="border-bottom pb-3">
              <div class="d-flex justify-content-between small mb-1">
                <strong><?= e($rev['buyer_name']) ?></strong>
                <span class="text-muted"><?= format_date($rev['created_at']) ?></span>
              </div>
              <div class="text-warning small mb-1"><?= str_repeat('★', (int) $rev['rating']) ?></div>
              <?php if (!empty($rev['title'])): ?>
                <div class="fw-semibold small"><?= e($rev['title']) ?></div>
              <?php endif; ?>
              <p class="small text-secondary mb-1"><?= e($rev['comment']) ?></p>
              <?php if (!empty($rev['response_text'])): ?>
                <div class="bg-light p-2 rounded small mt-2 border-start border-3 border-warning">
                  <strong>Seller Response:</strong> <?= e($rev['response_text']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="mx-card p-4">
      <h6 class="fw-bold mb-2">Write a Product Review</h6>
      <p class="small text-muted mb-3">Reviews are enabled for verified buyers who have purchased this item.</p>
      <?php if ($currentUser !== null): ?>
        <form action="/products/<?= e($product['slug']) ?>/review" method="post" class="d-grid gap-2">
          <?= csrf_field() ?>
          <select name="rating" class="form-select form-select-sm">
            <option value="5">5 Stars — Excellent</option>
            <option value="4">4 Stars — Good</option>
            <option value="3">3 Stars — Average</option>
            <option value="2">2 Stars — Fair</option>
            <option value="1">1 Star — Poor</option>
          </select>
          <input type="text" name="title" class="form-control form-control-sm" placeholder="Headline (optional)">
          <textarea name="comment" rows="3" class="form-control form-control-sm" required placeholder="Share your experience..."></textarea>
          <button type="submit" class="btn btn-sm mx-btn-primary">Submit Review</button>
        </form>
      <?php else: ?>
        <a href="/login" class="btn btn-sm mx-btn-primary">Sign In to Review</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($relatedProducts !== []): ?>
<section>
  <h5 class="fw-bold mb-3">Related Products</h5>
  <div class="row g-3">
    <?php foreach (array_slice($relatedProducts, 0, 4) as $rp): ?>
      <div class="col-sm-6 col-lg-3"><?= $renderPartial('components/product-card', ['product' => $rp]) ?></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

