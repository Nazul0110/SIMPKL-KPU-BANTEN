@if($paginator->hasPages())
    @php
        $paginationId = 'list-'.$paginator->getPageName();
        $paginator->fragment($paginationId);
        $firstPage = max(1, min($paginator->currentPage() - 1, $paginator->lastPage() - 2));
    @endphp
    <div class="rl-pagination" id="{{ $paginationId }}">
        <span class="rl-count">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</span>
        <nav class="rl-pages" aria-label="Navigasi halaman">
            @if($paginator->previousPageUrl())<a href="{{ $paginator->previousPageUrl() }}" aria-label="Halaman sebelumnya">‹</a>@else<span aria-disabled="true">‹</span>@endif
            @for($p = $firstPage; $p <= min($paginator->lastPage(), $firstPage + 2); $p++)
                @if($p === $paginator->currentPage())<span aria-current="page" class="rl-current">{{ $p }}</span>@else<a href="{{ $paginator->url($p) }}" aria-label="Halaman {{ $p }}">{{ $p }}</a>@endif
            @endfor
            @if($paginator->nextPageUrl())<a href="{{ $paginator->nextPageUrl() }}" aria-label="Halaman berikutnya">›</a>@else<span aria-disabled="true">›</span>@endif
        </nav>
        <form class="rl-jump" method="get" action="{{ $paginator->path() }}#{{ $paginationId }}">
            @foreach(request()->except($paginator->getPageName()) as $name=>$value)
                @if(is_scalar($value) && $name !== 'per_halaman')<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
            @endforeach
            <input type="hidden" name="per_halaman" value="{{ \App\Services\ResponsiveList::mobile(request()) ? '5' : 'desktop' }}">
            <label for="{{ $paginationId }}-jump" class="rl-jump-label">Halaman</label>
            <input id="{{ $paginationId }}-jump" aria-label="Nomor halaman" name="{{ $paginator->getPageName() }}" type="number" min="1" max="{{ $paginator->lastPage() }}" value="{{ $paginator->currentPage() }}" required>
            <button type="submit">Buka</button>
        </form>
    </div>
@endif
