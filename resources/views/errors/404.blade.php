@extends('layouts.public')
@section('content')
<div class="mx-card p-5 text-center my-4">
  <div class="badge bg-secondary-subtle text-secondary mb-2">HTTP 404</div>
  <h2 class="fw-bold mb-2">Page Not Found</h2>
  <p class="text-muted mb-4">{{ $message ?? 'The requested page could not be found.' }}</p>
  <a href="/" class="btn mx-btn-primary">Return Home</a>
</div>
@endsection

