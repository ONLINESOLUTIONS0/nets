@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" style="display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin-top: 8px;">
        @if ($paginator->onFirstPage())
            <span style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-secondary); opacity: 0.45; font-size: 0.85rem;">&lsaquo; Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-primary); text-decoration: none; font-size: 0.85rem;">&lsaquo; Previous</a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-primary); text-decoration: none; font-size: 0.85rem;">Next &rsaquo;</a>
        @else
            <span style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); color: var(--text-secondary); opacity: 0.45; font-size: 0.85rem;">Next &rsaquo;</span>
        @endif
    </nav>
@endif
