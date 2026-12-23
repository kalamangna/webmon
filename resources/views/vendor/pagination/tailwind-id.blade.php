@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-4">
        <div class="grid flex-1 grid-cols-[1fr_auto_1fr] items-center gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex h-11 items-center justify-self-start whitespace-nowrap rounded-lg border border-hairline bg-surface-subtle px-3 text-xs font-medium text-ink-muted opacity-60">
                    Sebelumnya
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    class="inline-flex h-11 items-center justify-self-start whitespace-nowrap rounded-lg border border-control bg-surface px-3 text-xs font-medium text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink"
                >
                    Sebelumnya
                </a>
            @endif

            <span
                aria-label="Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}"
                class="whitespace-nowrap font-mono text-xs tabular-nums text-ink-muted"
            >
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="inline-flex h-11 items-center justify-self-end whitespace-nowrap rounded-lg border border-control bg-surface px-3 text-xs font-medium text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink"
                >
                    Berikutnya
                </a>
            @else
                <span aria-disabled="true" class="inline-flex h-11 items-center justify-self-end whitespace-nowrap rounded-lg border border-hairline bg-surface-subtle px-3 text-xs font-medium text-ink-muted opacity-60">
                    Berikutnya
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:flex-wrap sm:items-center sm:justify-between sm:gap-3">
            <p class="text-xs text-ink-muted">
                Menampilkan
                <span class="font-mono tabular-nums text-ink">{{ $paginator->firstItem() }}</span>
                sampai
                <span class="font-mono tabular-nums text-ink">{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-mono tabular-nums text-ink">{{ $paginator->total() }}</span>
                website
            </p>

            <div class="inline-flex flex-wrap items-center justify-end gap-1">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="inline-flex h-10 items-center rounded-lg border border-hairline bg-surface-subtle px-3 text-xs font-medium text-ink-muted opacity-60 lg:h-9">
                        Sebelumnya
                    </span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        class="inline-flex h-10 items-center rounded-lg border border-control bg-surface px-3 text-xs font-medium text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink lg:h-9"
                    >
                        Sebelumnya
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-hidden="true" class="inline-flex h-10 items-center px-2 text-xs text-ink-muted lg:h-9">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span
                                    aria-current="page"
                                    class="inline-flex h-10 min-w-10 items-center justify-center rounded-lg bg-brand px-3 font-mono text-xs font-semibold tabular-nums text-white lg:h-9 lg:min-w-9"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    aria-label="Halaman {{ $page }}"
                                    class="inline-flex h-10 min-w-10 items-center justify-center rounded-lg border border-control bg-surface px-3 font-mono text-xs tabular-nums text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink lg:h-9 lg:min-w-9"
                                >
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        rel="next"
                        class="inline-flex h-10 items-center rounded-lg border border-control bg-surface px-3 text-xs font-medium text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink lg:h-9"
                    >
                        Berikutnya
                    </a>
                @else
                    <span aria-disabled="true" class="inline-flex h-10 items-center rounded-lg border border-hairline bg-surface-subtle px-3 text-xs font-medium text-ink-muted opacity-60 lg:h-9">
                        Berikutnya
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
