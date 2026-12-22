@props(['groupCards', 'query'])

<section class="mb-6" data-search-category-slider>
    <div class="relative max-w-[1500px]">
        <button type="button"
                class="absolute left-[-16px] top-1/2 z-10 hidden h-[32px] w-[32px] -translate-y-1/2 items-center justify-center rounded-full border border-[#e5e5e5] bg-white shadow-md"
                aria-label="Предыдущие категории"
                data-search-category-prev>
            @include('products.icons.chevron-left-thin')
        </button>

        <div class="overflow-hidden" data-search-category-track>
            <div class="flex gap-4">
                @foreach($groupCards as $item)
                    <a href="{{ route('search.results', [
                            'search' => $query,
                            'group' => $item['category']->slug,
                        ]) }}"
                       class="flex h-[88px] w-[220px] shrink-0 items-center gap-3 rounded-[10px] bg-white px-3 transition-colors hover:bg-[#f8f8f8]">
                        <img src="{{ $item['category']->imageUrl() }}"
                             alt="{{ $item['category']->title }}"
                             class="h-[56px] w-[56px] shrink-0 object-contain">
                        <span class="min-w-0">
                            <span class="block truncate text-[15px] font-semibold text-[#231f20]">
                                {{ $item['category']->title }}
                            </span>
                            <span class="mt-1 block text-[13px] text-[#8c8c8c]">
                                {{ $item['count'] }}
                                {{ trans_choice('товар|товара|товаров', $item['count']) }}
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        <button type="button"
                class="absolute right-[-16px] top-1/2 z-10 flex h-[32px] w-[32px] -translate-y-1/2 items-center justify-center rounded-full border border-[#e5e5e5] bg-white shadow-md"
                aria-label="Следующие категории"
                data-search-category-next>
            @include('products.icons.chevron-right-thin')
        </button>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const slider = document.querySelector('[data-search-category-slider]');
    const track = slider?.querySelector('[data-search-category-track]');
    const prev = slider?.querySelector('[data-search-category-prev]');
    const next = slider?.querySelector('[data-search-category-next]');
    if (!track || !prev || !next) return;

    const updateButtons = () => {
        const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
        prev.classList.toggle('hidden', track.scrollLeft <= 0);
        prev.classList.toggle('flex', track.scrollLeft > 0);
        next.classList.toggle('hidden', track.scrollLeft >= maxScroll);
        next.classList.toggle('flex', track.scrollLeft < maxScroll);
    };

    prev.addEventListener('click', () => {
        track.scrollBy({left: -260, behavior: 'smooth'});
    });
    next.addEventListener('click', () => {
        track.scrollBy({left: 260, behavior: 'smooth'});
    });
    track.addEventListener('scroll', updateButtons);
    window.addEventListener('resize', updateButtons);
    updateButtons();
});
</script>
