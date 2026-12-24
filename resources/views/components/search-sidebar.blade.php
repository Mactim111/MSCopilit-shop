@props([
    'query',
    'sort',
    'selectedGroup',
    'selectedCategory',
    'selectedSubcategory',
    'scopeCount',
    'sidebarGroups',
    'sidebarCategories',
    'sidebarSubcategories',
    'brands',
    'activeBrands',
    'minPrice',
    'maxPrice',
    'clearFiltersUrl',
])

@php
    $allCategoriesUrl = route('search.results', array_filter([
        'search' => $query,
        'sort' => $sort !== 'relevance' ? $sort : null,
    ]));
    $groupUrl = $selectedGroup
        ? route('search.results', [
            'search' => $query,
            'group' => $selectedGroup->slug,
            'sort' => $sort !== 'relevance' ? $sort : null,
        ])
        : null;
    $categoryUrl = $selectedGroup && $selectedCategory
        ? route('search.results', [
            'search' => $query,
            'group' => $selectedGroup->slug,
            'category' => $selectedCategory->slug,
            'sort' => $sort !== 'relevance' ? $sort : null,
        ])
        : null;
@endphp

<aside class="w-full text-left" data-search-sidebar>
    <nav class="mb-4">
        @if($selectedGroup)
            <a href="{{ $allCategoriesUrl }}"
               class="flex relative items-center gap-2 py-2 pl-6 pr-4 text-[16px] text-[#231f20] transition-colors hover:text-[#dc092e]">
                <span class="absolute left-2 top-1/2 -translate-y-1/2 text-[#8c8c8c] items-center justify-center">@include('products.icons.chevron-left')</span>
                <span>Во всех категориях</span>
            </a>
        @endif

        @if($selectedGroup)
            @if($selectedCategory)
                <a href="{{ $groupUrl }}"
                   class="flex relative items-center gap-2 py-2 pl-6 pr-4 text-[16px] text-[#231f20] transition-colors hover:text-[#dc092e]">
                    <span class="absolute left-2 top-1/2 -translate-y-1/2 text-[#8c8c8c] items-center justify-center">@include('products.icons.chevron-left')</span>
                    <span class="min-w-0 flex-1 truncate">{{ $selectedGroup->title }}</span>
                    <span class="text-[13px] text-[#8c8c8c]">{{ $scopeCount }}</span>
                </a>
            @else
                <div class="flex items-center justify-between rounded-[10px] bg-[#f6f6f6] pl-6 pr-4 py-2 text-[16px] text-[#231f20]">
                    <span class="min-w-0 truncate">{{ $selectedGroup->title }}</span>
                    <span class="text-[13px] text-[#8c8c8c]">{{ $scopeCount }}</span>
                </div>
            @endif
        @endif

        @if($selectedCategory)
            @if($selectedSubcategory)
                <a href="{{ $categoryUrl }}"
                   class="flex relative items-center gap-2 py-2 pl-6 pr-4 text-[16px] text-[#231f20] transition-colors hover:text-[#dc092e]">
                    <span class="absolute left-2 top-1/2 -translate-y-1/2 text-[#8c8c8c] items-center justify-center">@include('products.icons.chevron-left')</span>
                    <span class="min-w-0 flex-1 truncate">{{ $selectedCategory->title }}</span>
                    <span class="text-[13px] text-[#8c8c8c]">{{ $scopeCount }}</span>
                </a>
            @else
                <div class="flex items-center justify-between rounded-[10px] bg-[#f6f6f6] pl-6 pr-4 py-2 text-[16px] text-[#231f20]">
                    <span class="min-w-0 truncate">{{ $selectedCategory->title }}</span>
                    <span class="text-[13px] text-[#8c8c8c]">{{ $scopeCount }}</span>
                </div>
            @endif
        @endif

        @if($selectedSubcategory)
            <div class="flex items-center justify-between rounded-[10px] bg-[#f6f6f6] pl-6 pr-4 py-2 text-[16px] text-[#231f20]">
                <span class="min-w-0 truncate">{{ $selectedSubcategory->title }}</span>
                <span class="text-[13px] text-[#8c8c8c]">{{ $scopeCount }}</span>
            </div>
        @endif

        @php
            $navigationItems = $selectedSubcategory
                ? collect()
                : ($selectedCategory ? $sidebarSubcategories : ($selectedGroup ? $sidebarCategories : $sidebarGroups));
            $navigationPadding = $selectedGroup ? 'pl-9' : 'pl-0';
        @endphp

        @foreach($navigationItems as $item)
            <a href="{{ $item['url'] }}"
               class="{{ $loop->index >= 5 ? 'hidden ' : '' }}{{ $navigationPadding }} flex items-center justify-between py-2 pr-4 text-[16px] text-[#231f20] transition-colors hover:text-[#dc092e]"
               data-search-sidebar-item>
                <span class="min-w-0 truncate">{{ $item['category']->title }}</span>
                <span class="text-[13px] text-[#8c8c8c]">{{ $item['count'] }}</span>
            </a>
        @endforeach

        @if($navigationItems->count() > 5)
            <button type="button"
                    class="mt-[10px] w-full text-center text-[16px] text-[#dc092e] transition-colors hover:text-[#a80723]"
                    data-search-sidebar-toggle>
                Показать все
            </button>
        @endif
    </nav>

    <hr class="my-[14px] border-t border-dashed border-[#8c8c8c]">

    <form method="GET" action="{{ route('search.results') }}" data-search-filter-form>
        <input type="hidden" name="search" value="{{ $query }}">
        @if($selectedGroup)
            <input type="hidden" name="group" value="{{ $selectedGroup->slug }}">
        @endif
        @if($selectedCategory)
            <input type="hidden" name="category" value="{{ $selectedCategory->slug }}">
        @endif
        @if($selectedSubcategory)
            <input type="hidden" name="subcategory" value="{{ $selectedSubcategory->slug }}">
        @endif
        @if($sort !== 'relevance')
            <input type="hidden" name="sort" value="{{ $sort }}">
        @endif

        <div class="mb-[14px]">
            <h2 class="mb-3 text-left text-[15px] font-bold text-[#231f20]">Цена, руб.</h2>
            <div class="flex gap-2">
                <input type="number"
                       name="price_min"
                       min="0"
                       value="{{ request('price_min') }}"
                       placeholder="от {{ number_format($minPrice, 0, '.', ' ') }}"
                       class="h-[40px] w-full min-w-0 rounded-[10px] border border-[#b2b1b1] px-3 text-[15px] text-[#231f20] outline-none focus:border-[#231f20]"
                       data-search-price-input>
                <input type="number"
                       name="price_max"
                       min="0"
                       value="{{ request('price_max') }}"
                       placeholder="до {{ number_format($maxPrice, 0, '.', ' ') }}"
                       class="h-[40px] w-full min-w-0 rounded-[10px] border border-[#b2b1b1] px-3 text-[15px] text-[#231f20] outline-none focus:border-[#231f20]"
                       data-search-price-input>
            </div>
        </div>

        <hr class="my-[14px] border-t border-dashed border-[#8c8c8c]">

        <div>
            <h2 class="mb-3 text-left text-[15px] font-bold text-[#231f20]">Бренд</h2>
            <div class="relative mb-3">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#8c8c8c]">
                    @include('products.icons.search-icon')
                </span>
                <input type="text"
                       placeholder="Поиск"
                       autocomplete="off"
                       class="h-12 w-full rounded-[10px] border border-[#b2b1b1] pl-9 pr-9 text-[15px] text-[#231f20] outline-none focus:border-[#231f20]"
                       data-search-brand-search>
                <button type="button"
                        class="absolute right-3 top-1/2 hidden -translate-y-1/2 text-[#b2b1b1] hover:text-[#231f20] justify-center w-[14px] h-[14px]"
                        aria-label="Очистить поиск бренда"
                        data-search-brand-clear>
                    @include('products.icons.close-icon')
                </button>
            </div>

            <div class="flex flex-col">
                @foreach($brands as $item)
                    <label class="flex items-center justify-between py-2 text-[15px] text-[#231f20]"
                           data-search-brand-item>
                        <span class="flex items-center gap-2">
                            <input type="checkbox"
                                   name="brand[]"
                                   value="{{ $item['brand']->slug }}"
                                   @checked(in_array($item['brand']->slug, $activeBrands, true))
                                   data-search-brand-checkbox>
                            <span data-search-brand-label>{{ $item['brand']->title }}</span>
                        </span>
                        <span class="text-[13px] text-[#8c8c8c]">{{ $item['count'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <a href="{{ $clearFiltersUrl }}"
           class="mt-4 flex h-[40px] w-full items-center justify-center rounded-[10px] bg-[#dc092e] text-[15px] font-semibold text-white transition-colors hover:bg-[#a80723]">
            Очистить фильтры
        </a>
    </form>
</aside>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('[data-search-sidebar]');
    if (!sidebar) return;

    const toggle = sidebar.querySelector('[data-search-sidebar-toggle]');
    const extraItems = [...sidebar.querySelectorAll('[data-search-sidebar-item]')]
        .filter(item => item.classList.contains('hidden'));
    let expanded = false;

    toggle?.addEventListener('click', () => {
        expanded = !expanded;
        extraItems.forEach(item => item.classList.toggle('hidden', !expanded));
        toggle.textContent = expanded ? 'Скрыть' : 'Показать все';
    });

    const filterForm = sidebar.querySelector('[data-search-filter-form]');
    filterForm?.querySelectorAll('[data-search-price-input], [data-search-brand-checkbox]')
        .forEach(input => input.addEventListener('change', () => filterForm.requestSubmit()));

    const brandSearch = sidebar.querySelector('[data-search-brand-search]');
    const brandClear = sidebar.querySelector('[data-search-brand-clear]');
    const brandItems = [...sidebar.querySelectorAll('[data-search-brand-item]')];

    const runBrandSearch = () => {
        const query = brandSearch.value.trim().toLowerCase();
        brandClear.classList.toggle('hidden', query === '');

        brandItems.forEach(item => {
            const label = item.querySelector('[data-search-brand-label]');
            const text = label.textContent;
            const match = query === '' || text.toLowerCase().includes(query);
            item.classList.toggle('hidden', !match);

            if (query !== '' && match) {
                const escaped = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                label.innerHTML = text.replace(
                    new RegExp(`(${escaped})`, 'gi'),
                    '<strong class="font-semibold">$1</strong>'
                );
            } else {
                label.textContent = text;
            }
        });
    };

    brandSearch?.addEventListener('input', runBrandSearch);
    brandClear?.addEventListener('click', () => {
        brandSearch.value = '';
        runBrandSearch();
        brandSearch.focus();
    });
});
</script>
