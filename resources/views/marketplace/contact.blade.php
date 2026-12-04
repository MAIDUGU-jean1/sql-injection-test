@extends('layouts.public')
@section('content')
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="mx-card p-4">
      <h4 class="fw-bold mb-1">Contact MarketX</h4>
      <p class="small text-muted mb-4">Questions about seller onboarding, orders, or the training laboratory? Send us a message.</p>
      <form action="/contact" method="post" class="d-grid gap-3">
        @csrf
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Your Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
        </div>
        <div>
          <label class="form-label small fw-medium">Subject</label>
          <input type="text" name="subject" class="form-control" required>
        </div>
        <div>
          <label class="form-label small fw-medium">Message</label>
          <textarea name="message" rows="4" class="form-control" required></textarea>
        </div>
        <button type="submit" class="btn mx-btn-primary">Send Message</button>
      </form>
    </div>
  </div>
</div>


@endsection
