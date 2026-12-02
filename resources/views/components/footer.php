<footer class="bg-dark text-light mt-5 pt-5 pb-4">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 fw-bold fs-5 mb-2">
          <img src="/assets/images/brand/logo.svg" alt="MarketX" width="28" height="28">
          <span>MarketX</span>
        </div>
        <p class="text-secondary small mb-3">
          Multi-vendor engineering marketplace paired with an isolated web application security & digital forensics laboratory.
        </p>
        <div class="small text-secondary">Simulated payments only. Training & educational use.</div>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="fw-semibold mb-3">Marketplace</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="/products" class="text-secondary text-decoration-none">All Products</a></li>
          <li><a href="/categories" class="text-secondary text-decoration-none">Categories</a></li>
          <li><a href="/products?on_sale=1" class="text-secondary text-decoration-none">Special Offers</a></li>
          <li><a href="/register" class="text-secondary text-decoration-none">Become a Seller</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="fw-semibold mb-3">Company</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="/about" class="text-secondary text-decoration-none">About Us</a></li>
          <li><a href="/contact" class="text-secondary text-decoration-none">Contact</a></li>
          <li><a href="/privacy" class="text-secondary text-decoration-none">Privacy Policy</a></li>
          <li><a href="/terms" class="text-secondary text-decoration-none">Terms & Conditions</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h6 class="fw-semibold mb-2">Stay Updated</h6>
        <p class="text-secondary small mb-2">Receive product releases and new Security Lab module alerts.</p>
        <form action="/newsletter/subscribe" method="post" class="d-flex gap-2">
          <?= csrf_field() ?>
          <input type="email" name="email" class="form-control form-control-sm" placeholder="you@example.com" required>
          <button type="submit" class="btn btn-sm mx-btn-accent text-nowrap">Subscribe</button>
        </form>
      </div>
    </div>
    <hr class="border-secondary my-4">
    <div class="d-flex flex-wrap justify-content-between small text-secondary">
      <span>© <?= date('Y') ?> MarketX Platform. Pure PHP 8.2+ Architecture.</span>
      <span>Isolated Security Lab & Forensics Ready</span>
    </div>
  </div>
</footer>

