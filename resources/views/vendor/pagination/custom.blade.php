@if ($paginator->hasPages())
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $pageName = $paginator->getPageName();

        $elements = [];
        if ($lastPage <= 5) {
            $elements = range(1, $lastPage);
        } elseif ($currentPage <= 2 || $currentPage >= $lastPage - 1) {
            $elements = [1, 2, 'ellipsis', $lastPage - 1, $lastPage];
        } else {
            $elements = [1];
            $windowStart = $currentPage - 1;
            $windowEnd = $currentPage + 1;

            if ($windowStart > 2) {
                $elements[] = 'ellipsis';
            }

            for ($p = $windowStart; $p <= $windowEnd; $p++) {
                $elements[] = $p;
            }

            if ($windowEnd < $lastPage - 1) {
                $elements[] = 'ellipsis';
            }

            $elements[] = $lastPage;
        }
    @endphp

    <div class="w-full flex justify-center py-4">
        <nav class="inline-flex max-w-full rounded-md shadow-sm -space-x-px" aria-label="{{ __('Pagination Navigation') }}">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span class="relative inline-flex items-center px-2.5 sm:px-4 py-2 rounded-l-md border border-white/10 bg-[#1A0F07] text-sm font-medium text-gray-500 opacity-60 cursor-not-allowed" aria-disabled="true" aria-label="{{ __('Previous') }}">
                    <i class="fas fa-chevron-left text-xs" aria-hidden="true"></i>
                    <span class="sr-only">{{ __('Previous') }}</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="relative inline-flex items-center px-2.5 sm:px-4 py-2 rounded-l-md border border-white/10 bg-[#2E1E10] text-sm font-medium text-gray-200 hover:bg-[#3D2514] hover:text-[#D4A569] transition-colors" aria-label="{{ __('Previous') }}">
                    <i class="fas fa-chevron-left text-xs" aria-hidden="true"></i>
                    <span class="sr-only">{{ __('Previous') }}</span>
                </a>
            @endif

            {{-- Page Numbers & Editable Ellipses --}}
            @foreach ($elements as $element)
                @if ($element === 'ellipsis')
                    <form
                        class="pagination-jump-form relative inline-flex m-0 p-0"
                        data-url-template="{{ $paginator->url(1) }}"
                        data-page-name="{{ $pageName }}"
                        data-min-page="1"
                        data-max-page="{{ $lastPage }}"
                        data-current-page="{{ $currentPage }}"
                    >
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            enterkeyhint="go"
                            autocomplete="off"
                            value=""
                            placeholder="..."
                            title="{{ __('Ketik halaman (1 - :max) lalu tekan Enter', ['max' => $lastPage]) }}"
                            aria-label="{{ __('Loncat ke halaman (1 sampai :max)', ['max' => $lastPage]) }}"
                            class="pagination-jump-input appearance-none rounded-none w-10 sm:w-12 px-1 py-2 border border-white/10 bg-[#2E1E10] text-sm leading-5 font-medium text-gray-200 text-center placeholder:text-gray-300 hover:bg-[#3D2514] hover:text-[#D4A569] focus:bg-[#3D2514] focus:text-white focus:outline-none focus:ring-1 focus:ring-[#D4A569] focus:border-[#D4A569] focus:z-20 transition-colors"
                        >
                    </form>
                @elseif ($element == $currentPage)
                    <span aria-current="page" class="relative inline-flex items-center px-2.5 sm:px-4 py-2 border border-[#C8902A] bg-gradient-to-r from-[#D4A569] to-[#C8902A] text-sm font-extrabold text-[#1A0F07] z-10 shadow-inner">
                        {{ $element }}
                    </span>
                @else
                    <a href="{{ $paginator->url($element) }}" class="relative inline-flex items-center px-2.5 sm:px-4 py-2 border border-white/10 bg-[#2E1E10] text-sm font-medium text-gray-200 hover:bg-[#3D2514] hover:text-[#D4A569] transition-colors" aria-label="{{ __('Go to page :page', ['page' => $element]) }}">
                        {{ $element }}
                    </a>
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="relative inline-flex items-center px-2.5 sm:px-4 py-2 rounded-r-md border border-white/10 bg-[#2E1E10] text-sm font-medium text-gray-200 hover:bg-[#3D2514] hover:text-[#D4A569] transition-colors" aria-label="{{ __('Next') }}">
                    <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
                    <span class="sr-only">{{ __('Next') }}</span>
                </a>
            @else
                <span class="relative inline-flex items-center px-2.5 sm:px-4 py-2 rounded-r-md border border-white/10 bg-[#1A0F07] text-sm font-medium text-gray-500 opacity-60 cursor-not-allowed" aria-disabled="true" aria-label="{{ __('Next') }}">
                    <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
                    <span class="sr-only">{{ __('Next') }}</span>
                </span>
            @endif
        </nav>
    </div>

    @once
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('.pagination-jump-form').forEach(function (form) {
                    const input = form.querySelector('.pagination-jump-input');
                    if (!input) return;

                    const minPage = parseInt(form.dataset.minPage || '1', 10);
                    const maxPage = parseInt(form.dataset.maxPage || '1', 10);
                    const currentPage = parseInt(form.dataset.currentPage || '1', 10);
                    const pageName = form.dataset.pageName || 'page';
                    const urlTemplate = form.dataset.urlTemplate || window.location.href;

                    function sanitizeValue(raw) {
                        if (typeof raw !== 'string') return '';
                        if (raw.trim().startsWith('-')) return '';
                        const digits = raw.replace(/[^0-9]/g, '').replace(/^0+/, '');
                        if (!digits) return '';
                        const num = parseInt(digits, 10);
                        if (Number.isNaN(num) || num < minPage) return '';
                        if (num > maxPage) return String(maxPage);
                        return String(num);
                    }

                    input.addEventListener('focus', function () {
                        input.select();
                    });

                    input.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') {
                            input.value = '';
                            input.blur();
                            return;
                        }
                        if (e.key === 'Enter') {
                            return;
                        }
                        const allowedKeys = [
                            'Backspace', 'Delete', 'Tab',
                            'ArrowLeft', 'ArrowRight', 'Home', 'End'
                        ];
                        if (allowedKeys.includes(e.key) || e.ctrlKey || e.metaKey || e.altKey) {
                            return;
                        }
                        if (!/^[0-9]$/.test(e.key)) {
                            e.preventDefault();
                        }
                    });

                    input.addEventListener('input', function () {
                        const clean = sanitizeValue(input.value);
                        if (input.value !== clean) {
                            input.value = clean;
                        }
                    });

                    input.addEventListener('blur', function () {
                        input.value = '';
                    });

                    form.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const clean = sanitizeValue(input.value);
                        const page = parseInt(clean, 10);

                        if (Number.isNaN(page) || page < minPage || page > maxPage) {
                            input.value = '';
                            return;
                        }

                        if (page === currentPage) {
                            input.value = '';
                            input.blur();
                            return;
                        }

                        const targetUrl = new URL(urlTemplate, window.location.origin);
                        targetUrl.searchParams.set(pageName, String(page));
                        window.location.href = targetUrl.toString();
                    });
                });
            });
        </script>
    @endonce
@endif
