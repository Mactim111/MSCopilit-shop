<div id="search-window"
        class="fixed left-0 hidden w-full max-w-[1027px] rounded-[8px] bg-white shadow-[0_4px_16px_rgba(51,51,51,0.14)]"
        role="dialog"
        aria-modal="false"
        aria-hidden="true"
        data-search-window>
    <template data-search-history-icon-template>
        @include('products.icons.history-icon')
    </template>
    <template data-search-frequent-icon-template>
        @include('products.icons.search-icon')
    </template>
    <template data-search-category-icon-template>
        @include('products.icons.category-icon')
    </template>

    <div class="grid grid-cols-12 gap-0 px-2 pb-5 pt-2">
        <div class="col-span-4 flex min-w-0 flex-col pr-2 pt-1">
            <section class="mb-4 hidden" data-search-history-section>
                <div class="mb-1 flex items-center justify-between px-4">
                    <h2 class="text-[13px] text-[#8c8c8c]">История</h2>
                    <button type="button"
                            class="cursor-pointer text-[13px] text-[#aaaaaa] transition-colors hover:text-[#231f20]"
                            data-search-history-clear>
                        Очистить
                    </button>
                </div>
                <ul class="flex flex-col" data-search-history></ul>
            </section>

            <section class="mb-4" data-search-frequent-section>
                <h2 class="mb-1 px-4 text-[13px] text-[#8c8c8c]">Часто ищут</h2>
                <ul class="flex flex-col" data-search-frequent></ul>
            </section>

            <section class="hidden" data-search-categories-section>
                <h2 class="mb-1 px-4 text-[13px] text-[#231f20]">Найти в категории</h2>
                <ul class="flex flex-col" data-search-categories></ul>
            </section>
        </div>

        <div class="col-span-8 min-w-0">
            <section>
                <h2 class="mb-2 px-4 py-1 text-left text-[13px] text-[#8c8c8c] font-semibold"
                        data-search-products-title>
                    Популярные товары
                </h2>
                <div class="flex flex-col gap-3" data-search-products></div>
                
            </section>
        </div>
    </div>
    <a href="{{ route('search.results') }}"
                        class="mb-4 ml-[320px] hidden w-fit items-center justify-center rounded-[10px] bg-[#dc092e] px-6 py-[13px] text-[16px] font-semibold text-white transition-colors hover:bg-[#a80723]"
                        data-search-all-results>
                    Смотреть все результаты
                </a>
    <p class="hidden px-4 py-6 text-center text-[14px] text-[#dc092e]" role="alert" data-search-error></p>
</div>
