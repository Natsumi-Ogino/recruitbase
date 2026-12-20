@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-center gap-2" role="navigation" aria-label="ページ移動">
        @if ($paginator->onFirstPage())
            <span class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-100 px-4 text-slate-400" aria-disabled="true">前へ</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-11 items-center rounded-lg border border-slate-400 bg-white px-4 font-semibold hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">前へ</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="inline-flex min-h-11 min-w-11 items-center justify-center text-slate-500">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg bg-[#0F766E] px-3 font-bold text-white" aria-current="page" aria-label="現在のページ {{ $page }}">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-slate-400 bg-white px-3 font-semibold hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2" aria-label="{{ $page }}ページへ移動">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-11 items-center rounded-lg border border-slate-400 bg-white px-4 font-semibold hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">次へ</a>
        @else
            <span class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-100 px-4 text-slate-400" aria-disabled="true">次へ</span>
        @endif
    </nav>
@endif
