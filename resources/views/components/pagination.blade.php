@if($paginator->hasPages())
<nav class="v7-pagination" aria-label="Halaman data">
    <span class="v7-pagination-summary">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data</span>
    <div class="v7-pagination-links">
        @if($paginator->onFirstPage())<span class="v7-page-disabled" aria-disabled="true">Sebelumnya</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
        @foreach($elements as $element)
            @if(is_string($element))<span aria-hidden="true">{{ $element }}</span>@endif
            @if(is_array($element))@foreach($element as $page=>$url)
                @if($page==$paginator->currentPage())<span aria-current="page" class="v7-page-current">{{ $page }}</span>@else<a href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>@endif
            @endforeach @endif
        @endforeach
        @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>@else<span class="v7-page-disabled" aria-disabled="true">Berikutnya</span>@endif
    </div>
</nav>
@endif
