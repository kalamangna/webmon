@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-4">
        <div class="flex flex-1 items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-10 items-center rounded-lg border border-zinc-200/80 bg-zinc-50 px-4 text-xs font-medium text-zinc-400 dark:border-zinc-800/80 dark:bg-zinc-900 dark:text-zinc-600">
                    Sebelumnya
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    class="inline-flex h-10 items-center rounded-lg border border-zinc-200 bg-white px-4 text-xs font-medium text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                >
                    Sebelumnya
                </a>
            @endif

            <span class="text-xs font-medium tabular-nums text-zinc-600 dark:text-zinc-400">
                Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="inline-flex h-10 items-center rounded-lg border border-zinc-200 bg-white px-4 text-xs font-medium text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                >
                    Berikutnya
                </a>
            @else
                <span class="inline-flex h-10 items-center rounded-lg border border-zinc-200/80 bg-zinc-50 px-4 text-xs font-medium text-zinc-400 dark:border-zinc-800/80 dark:bg-zinc-900 dark:text-zinc-600">
                    Berikutnya
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:flex-wrap sm:items-center sm:justify-between sm:gap-3">
            <p class="text-xs tabular-nums text-zinc-500 dark:text-zinc-400">
                Menampilkan
                <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $paginator->firstItem() }}</span>
                sampai
                <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $paginator->total() }}</span>
                website
            </p>

            <div class="inline-flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="inline-flex h-9 items-center rounded-lg border border-zinc-200/80 bg-zinc-50 px-3 text-xs font-medium text-zinc-400 dark:border-zinc-800/80 dark:bg-zinc-900 dark:text-zinc-600">
                        Sebelumnya
                    </span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        class="inline-flex h-9 items-center rounded-lg border border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        Sebelumnya
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex h-9 items-center px-2 text-xs text-zinc-400 dark:text-zinc-500">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span
                                    aria-current="page"
                                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-zinc-900 px-3 text-xs font-medium tabular-nums text-white dark:bg-zinc-100 dark:text-zinc-950"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-zinc-200 bg-white px-3 text-xs font-medium tabular-nums text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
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
                        class="inline-flex h-9 items-center rounded-lg border border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        Berikutnya
                    </a>
                @else
                    <span class="inline-flex h-9 items-center rounded-lg border border-zinc-200/80 bg-zinc-50 px-3 text-xs font-medium text-zinc-400 dark:border-zinc-800/80 dark:bg-zinc-900 dark:text-zinc-600">
                        Berikutnya
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
