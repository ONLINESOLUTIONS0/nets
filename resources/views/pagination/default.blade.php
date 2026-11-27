@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-top: 8px;">
        <div style="font-size: 0.85rem; color: var(--text-secondary);">
            Showing <strong style="color: var(--text-primary);">{{ $paginator->firstItem() }}</strong> to <strong style="color: var(--text-primary);">{{ $paginator->lastItem() }}</strong> of <strong style="color: var(--text-primary);">{{ $paginator->total() }}</strong> results
        </div>

        <ul style="display: flex; align-items: center; gap: 6px; list-style: none; margin: 0; padding: 0; flex-wrap: wrap;">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li aria-disabled="true" style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-secondary); opacity: 0.45; font-size: 0.85rem; cursor: not-allowed;">
                    &lsaquo; Prev
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" style="display: inline-block; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-primary); text-decoration: none; font-size: 0.85rem; background: rgba(255,255,255,0.04);">
                        &lsaquo; Prev
                    </a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-disabled="true" style="padding: 6px 10px; color: var(--text-secondary); font-size: 0.85rem;">{{ $element }}</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li aria-current="page" style="padding: 6px 12px; border-radius: 8px; background: var(--accent-blue, #38bdf8); color: #fff; font-weight: 700; font-size: 0.85rem;">
                                {{ $page }}
                            </li>
                        @else
                            <li>
                                <a href="{{ $url }}" style="display: inline-block; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-primary); text-decoration: none; font-size: 0.85rem; background: rgba(255,255,255,0.04);">
                                    {{ $page }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" style="display: inline-block; padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-primary); text-decoration: none; font-size: 0.85rem; background: rgba(255,255,255,0.04);">
                        Next &rsaquo;
                    </a>
                </li>
            @else
                <li aria-disabled="true" style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-secondary); opacity: 0.45; font-size: 0.85rem; cursor: not-allowed;">
                    Next &rsaquo;
                </li>
            @endif
        </ul>
    </nav>
@endif
