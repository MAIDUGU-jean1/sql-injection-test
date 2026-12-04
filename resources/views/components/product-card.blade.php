@php
$hasDiscount = !empty($product['discount_price']) && (float) $product['discount_price'] < (float) $product['price'];
$effectivePrice = $hasDiscount ? (float) $product['discount_price'] : (float) $product['price'];
@endphp
<div class="mx-product-card">
  <a href="/products/{{ $product['slug'] }}" class="mx-product-thumb text-decoration-none">
    <img src="{{ $product['primary_image'] ?: '/assets/images/placeholders/prod-keyboard.svg' }}" alt="{{ $product['name'] }}">
  </a>
  <div class="p-3 d-flex flex-column flex-grow-1">
    <div class="d-flex justify-content-between align-items-center mb-1">
      <span class="badge bg-light text-secondary border">{{ $product['category_name'] ?? 'Hardware' }}</span>
      @if ($hasDiscount)
        <span class="badge bg-danger-subtle text-danger">Sale</span>
      @endif
    </div>
    <h6 class="fw-semibold mb-1">
      <a href="/products/{{ $product['slug'] }}" class="text-dark text-decoration-none">{{ $product['name'] }}</a>
    </h6>
    <div class="small text-muted mb-2">
      by <a href="/store/{{ $product['store_slug'] ?? '' }}" class="text-decoration-none text-secondary">{{ $product['store_name'] ?? 'MarketX' }}</a>
    </div>
    <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between">
      <div>
        <span class="fw-bold text-dark">{{ format_money($effectivePrice) }}</span>
        @if ($hasDiscount)
          <span class="small text-muted text-decoration-line-through ms-1">{{ format_money($product['price']) }}</span>
        @endif
      </div>
      <form action="/cart/add" method="post">
        @csrf
        <input type="hidden" name="product_id" value="{{ (int) $product['id'] }}">
        <button type="submit" class="btn btn-sm mx-btn-primary" {{ (int) $product['quantity'] <= 0 ? 'disabled' : '' }}>
          {{ (int) $product['quantity'] > 0 ? 'Add' : 'Sold Out' }}
        </button>
      </form>
    </div>
  </div>
</div>

