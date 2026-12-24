@extends('layouts.main')

@section('title', $title)
@section('hide-category-slider', true)

@section('content')
    <div class="mx-auto max-w-[1500px] py-6">
        <div class="mb-6 flex items-baseline gap-3">
            <h1 class="text-left text-[34px] font-bold text-[#231f20]">{{ $title }}</h1>
            <span class="text-[20px] text-[#8c8c8c]">{{ $scopeCount }}</span>
        </div>

        @if(!$selectedGroup && $hasMatches)
            <x-search-category-slider :groupCards="$groupCards" :query="$query" />
        @endif

        @if(!$hasMatches)
            <div class="mb-8 flex items-center justify-center gap-3 rounded-[10px] bg-[#f6f6f6] px-6 py-5 text-[16px] text-[#231f20]">
                <span>По запросу «{{ $query }}» товары не найдены.</span>
                <a href="{{ route('home') }}" class="font-semibold text-[#dc092e] hover:text-[#a80723]">
                    На главную
                </a>
            </div>

            <h2 class="mb-5 text-left text-[34px] font-bold text-[#231f20]">Популярные товары</h2>
            <div class="grid grid-cols-4 gap-6">
                @foreach($popularVariants as $variant)
                    <x-search-variant-card
                        :variant="$variant"
                        :isFavorite="(bool) ($variant->is_favorite ?? false)"
                    />
                @endforeach
            </div>
        @else
            <div class="grid grid-cols-5 gap-6">
                <div class="col-span-1">
                    <x-search-sidebar
                        :query="$query"
                        :sort="$sort"
                        :selectedGroup="$selectedGroup"
                        :selectedCategory="$selectedCategory"
                        :selectedSubcategory="$selectedSubcategory"
                        :scopeCount="$scopeCount"
                        :sidebarGroups="$sidebarGroups"
                        :sidebarCategories="$sidebarCategories"
                        :sidebarSubcategories="$sidebarSubcategories"
                        :brands="$brands"
                        :activeBrands="$activeBrands"
                        :minPrice="$minPrice"
                        :maxPrice="$maxPrice"
                        :clearFiltersUrl="$clearFiltersUrl"
                    />
                </div>

                <div class="col-span-4">
                    <div class="mb-[14px] flex items-center justify-between">
                        @if($selectedTagLabel)
                            <div class="flex items-center rounded border px-2 py-[5px] text-[14px] text-[#231f20]">
                                <span>Категория: {{ $selectedTagLabel }}</span>
                                <a href="{{ $selectedTagUrl }}"
                                    class="ml-2 text-[#dc092e] hover:text-[#a80723] flex items-center justify-center w-[16px] h-[16px]"
                                    aria-label="Сбросить выбор категории">
                                    @include('products.icons.close-red')
                                </a>
                            </div>
                            <x-search-sorting :sort="$sort" />
                        @else
                            <x-search-sorting :sort="$sort" />
                        @endif
                    </div>

                    <div class="grid grid-cols-4 gap-6">
                        @foreach($searchVariants as $variant)
                            <x-search-variant-card
                                :variant="$variant"
                                :isFavorite="(bool) ($variant->is_favorite ?? false)"
                            />
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
