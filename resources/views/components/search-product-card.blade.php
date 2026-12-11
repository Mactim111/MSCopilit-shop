@foreach($variants as $variant)
    <a href="{{ $variant['url'] }}"
       class="flex pr-4 transition-colors hover:bg-[#f8f8f8]">
        <div class="h-[99px] w-[110px] shrink-0 overflow-hidden pb-[11px]">
            <img src="{{ $variant['image'] }}"
                 alt="{{ $variant['title'] }}"
                 class="h-full w-full object-contain">
        </div>

        <div class="px-4 flex min-w-0 flex-col">
            <div class="line-clamp-2 text-[15px] text-[#231f20] hover:text-[#dc092e]">
                {{ $variant['title'] }}
            </div>

            <div class="flex flex-wrap items-center gap-x-4 text-[13px] text-[#8c8c8c]">
                <span class="{{ $variant['rating'] > 0 ? 'text-[#ffb000]' : 'text-[#bdbbbc]' }}">
                    {{ $variant['rating'] > 0 ? '★' : '☆' }}
                    {{ number_format($variant['rating'], 1, '.', '') }}
                </span>
                <span class="text-[#231f20]">Код: {{ $variant['article'] }}</span>
            </div>

            <div class="flex flex-wrap items-baseline gap-2">
                <span class="text-[16px] font-bold text-[#231f20]">
                    {{ number_format($variant['price'], 2, '.', ' ') }} <i class="nbrb-icon text-[18px]">BYN</i>
                </span>

                @if($variant['old_price'] > $variant['price'])
                    <span class="text-[14px] text-[#8c8c8c] line-through">
                        {{ number_format($variant['old_price'], 2, '.', ' ') }}
                        <i class="nbrb-icon line-through text-[17px]">BYN</i>
                    </span>

                    @if($variant['discount_percent'])
                        <span class="text-[14px] font-semibold text-[#dc092e]">
                            -{{ $variant['discount_percent'] }}%
                        </span>
                    @endif
                @endif
            </div>
        </div>
    </a>
@endforeach
