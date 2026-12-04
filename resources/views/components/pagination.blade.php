@php
$totalPages = max(1, (int) ceil($total / max(1, $perPage)));
$sep = str_contains($baseUrl, '?') ? '&' : '?';
@endphp
@if ($totalPages > 1)
<nav aria-label="Pagination" class="mt-4">
  <ul class="pagination pagination-sm justify-content-center">
    <li class="page-item {{ $page <= 1 ? 'disabled' : '' }}">
      <a class="page-link" href="{{ $baseUrl . $sep . 'page=' . max(1, $page - 1) }}">Previous</a>
    </li>
    @for ($p = 1; $p <= $totalPages; $p++)
      <li class="page-item {{ $p === $page ? 'active' : '' }}">
        <a class="page-link" href="{{ $baseUrl . $sep . 'page=' . $p }}">{{ $p }}</a>
      </li>
    @endfor
    <li class="page-item {{ $page >= $totalPages ? 'disabled' : '' }}">
      <a class="page-link" href="{{ $baseUrl . $sep . 'page=' . min($totalPages, $page + 1) }}">Next</a>
    </li>
  </ul>
</nav>
@endif

