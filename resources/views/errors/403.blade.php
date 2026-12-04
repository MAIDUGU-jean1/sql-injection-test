@extends('layouts.public')
@section('content')
<div class="mx-card p-5 text-center my-4">
  <div class="badge bg-danger-subtle text-danger mb-2">HTTP 403 Forbidden</div>
  <h2 class="fw-bold mb-2">Access Denied</h2>
  <p class="text-muted mb-4">{{ $message ?? 'You do not have permission to access this resource.' }}</p>
  <a href="/" class="btn mx-btn-primary">Return Home</a>
</div>
@endsection

