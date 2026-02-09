@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-center gap-1">
        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <span
                class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-terminal-card/50 border border-terminal-border text-muted-foreground font-mono text-sm cursor-not-allowed opacity-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-terminal-card/50 border border-terminal-border text-muted-foreground font-mono text-sm hover:border-accent-orange/50 hover:text-foreground transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
        @endif

        {{-- Pagination Elements --}}
        @foreach ($elements as $element)
            {{-- "Three Dots" Separator --}}
            @if (is_string($element))
                <span
                    class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-terminal-card/50 border border-terminal-border text-muted-foreground font-mono text-sm">
                    {{ $element }}
                </span>
            @endif

            {{-- Array Of Links --}}
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span
                            class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-accent-orange text-white font-mono text-sm font-semibold shadow-lg shadow-accent-orange/20">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $url }}"
                            class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-terminal-card/50 border border-terminal-border text-muted-foreground font-mono text-sm hover:border-accent-orange/50 hover:text-foreground transition-all">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-terminal-card/50 border border-terminal-border text-muted-foreground font-mono text-sm hover:border-accent-orange/50 hover:text-foreground transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        @else
            <span
                class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-terminal-card/50 border border-terminal-border text-muted-foreground font-mono text-sm cursor-not-allowed opacity-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </span>
        @endif
    </nav>
@endif
