{{-- Seitennavigation für SEO-Listen. Erwartet $total, $page, $limit. --}}
<style>
.seo-pagination { display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:20px 0; }
.seo-pagination .btn { padding:6px 12px;font-size:13px;text-decoration:none; }
.seo-pagination-info { font-size:13px;color:var(--text-2);margin-right:8px; }
</style>
@php
    $total    = $total ?? 0;
    $page     = $page ?? 1;
    $lastPage = max(1, (int) ceil($total / max(1, (int) $limit)));
    $pageUrl  = fn (int $p) => request()->fullUrlWithQuery(['page' => $p]);
@endphp
@if($lastPage > 1)
<nav class="seo-pagination">
    <span class="seo-pagination-info">
        {{ number_format(($page - 1) * $limit + 1, 0, ',', '.') }}–{{ number_format(min($page * $limit, $total), 0, ',', '.') }}
        von {{ number_format($total, 0, ',', '.') }}
    </span>
    @if($page > 1)
        <a class="btn btn-secondary" href="{{ $pageUrl(1) }}">« Erste</a>
        <a class="btn btn-secondary" href="{{ $pageUrl($page - 1) }}">‹ Zurück</a>
    @endif
    @foreach(range(max(1, $page - 2), min($lastPage, $page + 2)) as $p)
        @if($p === $page)
            <span class="btn btn-primary" aria-current="page">{{ $p }}</span>
        @else
            <a class="btn btn-secondary" href="{{ $pageUrl($p) }}">{{ $p }}</a>
        @endif
    @endforeach
    @if($page < $lastPage)
        <a class="btn btn-secondary" href="{{ $pageUrl($page + 1) }}">Weiter ›</a>
        <a class="btn btn-secondary" href="{{ $pageUrl($lastPage) }}">Letzte »</a>
    @endif
</nav>
@endif
