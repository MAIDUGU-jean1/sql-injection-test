@foreach (['success' => 'alert-success', 'error' => 'alert-danger', 'warning' => 'alert-warning', 'info' => 'alert-info'] as $key => $cls)
  @if (session()->has($key))
    <div class="alert {{ $cls }} alert-dismissible fade show shadow-sm" role="alert">
      {{ session($key) }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif
@endforeach

