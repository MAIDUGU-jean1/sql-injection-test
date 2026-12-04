@extends('layouts.public')
@section('content')
<div class="mx-card p-5 text-center my-4">
  <div class="badge bg-danger-subtle text-danger mb-2">HTTP 500</div>
  <h2 class="fw-bold mb-2">Unexpected Server Error</h2>
  <p class="text-muted mb-3">{{ $errorMessage ?? 'An internal error occurred.' }}</p>
  <a href="/" class="btn mx-btn-primary mt-3">Return Home</a>
</div>
@endsection

