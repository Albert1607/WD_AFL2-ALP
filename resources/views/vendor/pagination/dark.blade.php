@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman layanan" class="w-full">
        {{-- Mobile pagination --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true"
                      class="inline-flex items-center px-4 py-2.5 text-sm font-medium text-slate-600 bg-white/3 border border-white/8 cursor-not-allowed">
                    ← Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="inline-flex items-center px-4 py-2.5 text-sm font-medium text-slate-200 glass-card hover:text-white hover:bg-white/12 transition-colors">
                    ← Sebelumnya
                </a>
            @endif

            <span class="text-xs text-slate-400">
                Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="inline-flex items-center px-4 py-2.5 text-sm font-medium text-slate-200 glass-card hover:text-white hover:bg-white/12 transition-colors">
                    Berikutnya →
                </a>
            @else
                <span aria-disabled="true"
                      class="inline-flex items-center px-4 py-2.5 text-sm font-medium text-slate-600 bg-white/3 border border-white/8 cursor-not-allowed">
                    Berikutnya →
                </span>
            @endif
        </div>

        {{-- Desktop pagination --}}
        <div class="hidden sm:flex sm:items-center sm:justify-between gap-4">
            <p class="text-sm text-slate-400">
                Menampilkan
                <span class="font-semibold text-white">{{ $paginator->firstItem() }}</span>
                –
                <span class="font-semibold text-white">{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-semibold text-white">{{ $paginator->total() }}</span>
                layanan
            </p>

            <div class="inline-flex items-center gap-1.5">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Halaman sebelumnya"
                          class="inline-flex items-center justify-center w-10 h-10 text-slate-600 bg-white/3 border border-white/8 cursor-not-allowed">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"
                       class="inline-flex items-center justify-center w-10 h-10 text-slate-300 glass-card hover:text-white hover:bg-white/12 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    {{-- "Three Dots" Separator --}}
                    @if (is_string($element))
                        <span aria-disabled="true"
                              class="inline-flex items-center justify-center w-10 h-10 text-sm text-slate-500">
                            {{ $element }}
                        </span>
                    @endif

                    {{-- Array Of Links --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                      class="inline-flex items-center justify-center min-w-10 h-10 px-3 text-sm font-semibold text-white bg-brand-blue border border-brand-blue shadow-lg shadow-blue-900/40 cursor-default">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}"
                                   class="inline-flex items-center justify-center min-w-10 h-10 px-3 text-sm font-medium text-slate-300 glass-card hover:text-white hover:bg-white/12 transition-colors">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"
                       class="inline-flex items-center justify-center w-10 h-10 text-slate-300 glass-card hover:text-white hover:bg-white/12 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Halaman berikutnya"
                          class="inline-flex items-center justify-center w-10 h-10 text-slate-600 bg-white/3 border border-white/8 cursor-not-allowed">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
