@props(['sort'])

@php
    $sortOptions = [
        'relevance' => 'По релевантности',
        'price_asc' => 'Сначала дешевле',
        'price_desc' => 'Сначала дороже',
        'popular' => 'По популярности',
        'discount' => 'По размеру скидки',
        'rating' => 'По рейтингу',
        'new' => 'По новизне',
    ];
    $currentSortLabel = $sortOptions[$sort] ?? $sortOptions['relevance'];
@endphp

<div class="relative w-[238px]" data-search-sort>
    <button type="button"
            class="flex items-center text-[14px] text-[#231f20]"
            data-search-sort-toggle>
        <span class="mr-2">Сортировка:</span>
        <span class="text-[#007eff]">{{ $currentSortLabel }}</span>
        <span class="ml-2 text-[#231f20]">▼</span>
    </button>

    <div class="absolute right-0 top-full z-50 mt-2 hidden w-[218px] rounded-[10px] bg-white p-4 shadow-lg"
         data-search-sort-dropdown>
        @foreach($sortOptions as $value => $label)
            <a href="{{ request()->fullUrlWithQuery(['sort' => $value, 'submitted' => null]) }}"
               class="block py-2 text-[15px] text-[#231f20] transition-colors hover:text-[#dc092e]">
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sort = document.querySelector('[data-search-sort]');
    const toggle = sort?.querySelector('[data-search-sort-toggle]');
    const dropdown = sort?.querySelector('[data-search-sort-dropdown]');
    if (!toggle || !dropdown) return;

    toggle.addEventListener('click', () => dropdown.classList.toggle('hidden'));
    document.addEventListener('click', event => {
        if (!sort.contains(event.target)) dropdown.classList.add('hidden');
    });
});
</script>
