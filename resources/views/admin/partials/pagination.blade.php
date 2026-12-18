@if ($paginator->hasPages())
    <nav class="adm-pager" role="navigation" aria-label="Pagination">
        <p class="adm-pager-info">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} sur {{ $paginator->total() }}
        </p>
        <ul>
            <li>
                @if ($paginator->onFirstPage())
                    <span class="is-disabled" aria-disabled="true"><span class="icon icon-chevron-left" aria-hidden="true"></span></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Page précédente"><span class="icon icon-chevron-left" aria-hidden="true"></span></a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="is-gap">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Page suivante"><span class="icon icon-chevron-right" aria-hidden="true"></span></a>
                @else
                    <span class="is-disabled" aria-disabled="true"><span class="icon icon-chevron-right" aria-hidden="true"></span></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
