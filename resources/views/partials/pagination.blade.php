@if ($paginator->hasPages())
<nav class="pagination-links" aria-label="Navigasi halaman">
  @if ($paginator->onFirstPage())<span class="disabled-page">← Sebelumnya</span>@else<a href="{{ $paginator->previousPageUrl() }}">← Sebelumnya</a>@endif
  <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
  @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">Berikutnya →</a>@else<span class="disabled-page">Berikutnya →</span>@endif
</nav>
@endif
