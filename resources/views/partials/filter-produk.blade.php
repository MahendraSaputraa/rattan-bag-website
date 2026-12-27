@php
    $allowedSorts = \App\Http\Controllers\Public\ProductController::ALLOWED_SORTS;
    $activeSort = ($sort ?? '') !== '' ? $sort : (in_array(request('sort'), $allowedSorts, true) ? request('sort') : null);
    $activeCategory = $categories->firstWhere('slug', $categorySlug);
@endphp

<div class="flex flex-wrap items-center gap-3" data-product-filters>
    {{-- Dropdown Kategori --}}
    <div class="relative" data-filter-dropdown>
        <button
            type="button"
            data-filter-trigger
            aria-expanded="false"
            aria-haspopup="true"
            class="inline-flex items-center gap-2 border {{ $activeCategory ? 'border-primary text-on-surface' : 'border-accent text-on-surface/90' }} bg-surface px-4 py-2 rounded-sm font-label text-sm font-medium hover:border-primary transition-colors cursor-pointer"
        >
            <span>{{ $activeCategory ? $activeCategory->translated('name') : __('ui.catalog.category_button') }}</span>
            <svg class="w-4 h-4 text-primary transition-transform duration-150" data-filter-chevron viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
            </svg>
        </button>

        <nav
            aria-label="Filter kategori"
            data-filter-menu
            class="hidden absolute left-0 lg:left-auto lg:right-0 mt-2 w-60 bg-surface border border-accent rounded-sm shadow-md py-2 z-20"
        >
            <a
                href="{{ route('products.index', array_filter(['search' => $search, 'sort' => $activeSort])) }}"
                class="block px-4 py-2 font-label text-sm transition-colors {{ $categorySlug === '' ? 'text-on-surface font-semibold bg-surface-alt/60' : 'text-primary hover:bg-surface-alt/40 hover:text-on-surface' }}"
            >
                {{ __('ui.catalog.all_categories') }}
            </a>
            @foreach ($categories as $category)
                <a
                    href="{{ route('products.index', array_filter(['category' => $category->slug, 'search' => $search, 'sort' => $activeSort])) }}"
                    class="block px-4 py-2 font-label text-sm transition-colors {{ $categorySlug === $category->slug ? 'text-on-surface font-semibold bg-surface-alt/60' : 'text-primary hover:bg-surface-alt/40 hover:text-on-surface' }}"
                >
                    {{ $category->translated('name') }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Dropdown Urutkan Harga --}}
    <div class="relative" data-filter-dropdown>
        <button
            type="button"
            data-filter-trigger
            aria-expanded="false"
            aria-haspopup="true"
            class="inline-flex items-center gap-2 border {{ $activeSort ? 'border-primary text-on-surface' : 'border-accent text-on-surface/90' }} bg-surface px-4 py-2 rounded-sm font-label text-sm font-medium hover:border-primary transition-colors cursor-pointer"
        >
            <span>{{ __('ui.catalog.sort_button') }}</span>
            <svg class="w-4 h-4 text-primary transition-transform duration-150" data-filter-chevron viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
            </svg>
        </button>

        <div
            data-filter-menu
            class="hidden absolute right-0 mt-2 w-64 bg-surface border border-accent rounded-sm shadow-md py-2 z-20"
        >
            <a
                href="{{ route('products.index', array_filter(['category' => $categorySlug, 'search' => $search])) }}"
                class="block px-4 py-2 font-label text-sm transition-colors {{ $activeSort === null ? 'text-on-surface font-semibold bg-surface-alt/60' : 'text-primary hover:bg-surface-alt/40 hover:text-on-surface' }}"
            >
                {{ __('ui.catalog.sort_latest') }}
            </a>
            <a
                href="{{ route('products.index', array_filter(['category' => $categorySlug, 'search' => $search, 'sort' => 'harga_terendah'])) }}"
                class="block px-4 py-2 font-label text-sm transition-colors {{ $activeSort === 'harga_terendah' ? 'text-on-surface font-semibold bg-surface-alt/60' : 'text-primary hover:bg-surface-alt/40 hover:text-on-surface' }}"
            >
                {{ __('ui.catalog.sort_price_asc') }}
            </a>
            <a
                href="{{ route('products.index', array_filter(['category' => $categorySlug, 'search' => $search, 'sort' => 'harga_tertinggi'])) }}"
                class="block px-4 py-2 font-label text-sm transition-colors {{ $activeSort === 'harga_tertinggi' ? 'text-on-surface font-semibold bg-surface-alt/60' : 'text-primary hover:bg-surface-alt/40 hover:text-on-surface' }}"
            >
                {{ __('ui.catalog.sort_price_desc') }}
            </a>
            <a
                href="{{ route('products.index', array_filter(['category' => $categorySlug, 'search' => $search, 'sort' => 'nama_az'])) }}"
                class="block px-4 py-2 font-label text-sm transition-colors {{ $activeSort === 'nama_az' ? 'text-on-surface font-semibold bg-surface-alt/60' : 'text-primary hover:bg-surface-alt/40 hover:text-on-surface' }}"
            >
                {{ __('ui.catalog.sort_name_asc') }}
            </a>
            <a
                href="{{ route('products.index', array_filter(['category' => $categorySlug, 'search' => $search, 'sort' => 'nama_za'])) }}"
                class="block px-4 py-2 font-label text-sm transition-colors {{ $activeSort === 'nama_za' ? 'text-on-surface font-semibold bg-surface-alt/60' : 'text-primary hover:bg-surface-alt/40 hover:text-on-surface' }}"
            >
                {{ __('ui.catalog.sort_name_desc') }}
            </a>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dropdowns = document.querySelectorAll('[data-filter-dropdown]');

        const closeAll = function (except) {
            dropdowns.forEach(function (dropdown) {
                if (dropdown === except) {
                    return;
                }
                const menu = dropdown.querySelector('[data-filter-menu]');
                const trigger = dropdown.querySelector('[data-filter-trigger]');
                const chevron = dropdown.querySelector('[data-filter-chevron]');
                if (menu) menu.classList.add('hidden');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
                if (chevron) chevron.classList.remove('rotate-180');
            });
        };

        dropdowns.forEach(function (dropdown) {
            const trigger = dropdown.querySelector('[data-filter-trigger]');
            const menu = dropdown.querySelector('[data-filter-menu]');
            const chevron = dropdown.querySelector('[data-filter-chevron]');
            if (!trigger || !menu) return;

            trigger.addEventListener('click', function (event) {
                event.stopPropagation();
                const isHidden = menu.classList.contains('hidden');
                closeAll(dropdown);
                menu.classList.toggle('hidden', !isHidden);
                trigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                if (chevron) chevron.classList.toggle('rotate-180', isHidden);
            });
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-filter-dropdown]')) {
                closeAll(null);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeAll(null);
            }
        });
    });
</script>
@endPushOnce
