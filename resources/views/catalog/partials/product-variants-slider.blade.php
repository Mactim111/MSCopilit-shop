@php
    use App\Models\CartItem;
    use Illuminate\Support\Facades\Auth;
    // Внедряем сервис корзины прямо в шаблон
    $cartService = app(App\Services\CartService::class);
@endphp

@if($product_variants_slider->count() >= 5)

{{-- у 5 ЭЛЕМЕНТ под ВСЕМИ слайдерами c карточками вариантов товаров стоит mb-[70px] НО! оно! так на странице не выглядит! поэтому у себя МОЖЕТ СТОИТ применить mb-[35px] ?!! --}}
<div class="w-full bg-white mb-[70px]">
    <div class="max-w-[1500px] mx-auto relative">

        {{-- Кнопки навигации --}}
        <button type="button"
            class="js-swiper-prev absolute left-[-16px] top-[45%] -translate-y-1/2
                   w-[32px] h-[32px] rounded-full bg-white border border-gray-100
                   shadow-md hover:shadow-lg transition flex items-center justify-center cursor-pointer z-20">
            <span class="text-red-600">@include('products.icons.chevron-left-thin')</span>
        </button>

        <button type="button"
            class="js-swiper-next absolute right-[-16px] top-[45%] -translate-y-1/2
                   w-[32px] h-[32px] rounded-full bg-white border border-gray-100
                   shadow-md hover:shadow-lg transition flex items-center justify-center cursor-pointer z-20">
            <span class="text-red-600">@include('products.icons.chevron-right-thin')</span>
        </button>

        {{-- SWIPER --}}
        {{-- data-space="6" + px-[6px] дадут суммарный gap 18px --}}
        <div class="js-swiper swiper w-full overflow-hidden"
            data-slides="5"
            data-space="6"
            data-loop="true"
            data-navigation="true"
            data-pagination="true"
            data-group="1">

            <div class="swiper-wrapper py-[10px]">
                @foreach($product_variants_slider as $variant)
                    {{-- 
                       px-[6px] возвращает крайние слайды ближе к кнопкам.
                       Теперь кнопка будет "резать" край карточки, а не висеть отдельно.
                    --}}
                    <div class="swiper-slide flex justify-center px-[4px] py-[6px]">
                        
                        {{-- 
                           ТЕНЬ (Shadow):
                           - Обычная: shadow-[0_2px_8px_rgba(0,0,0,0.1)] (едва заметная)
                           - Ховер: shadow-[0_4px_14px_rgba(0,0,0,0.22)] (тоньше и светлее, чем была)
                        --}}
                        <div class="w-full h-[470px] border border-gray-100 rounded-xl p-[12px] bg-white 
                                    shadow-[0_2px_8px_rgba(0,0,0,0.1)]
                                    transition-all duration-300
                                    hover:shadow-[0_4px_14px_rgba(0,0,0,0.22)]
                                    hover:border-gray-200
                                    focus-visible:shadow-[0_4px_14px_rgba(0,0,0,0.22)]
                                    focus-visible:border-gray-200
                                    focus-visible:outline-none flex flex-col group">
                                
                            {{-- Верхний блок --}}
                            <div class="flex justify-between items-center mb-3">
                                <div class="flex gap-2">
                                    @foreach($variant->labels as $label)
                                        <x-dynamic-component :component="'labels.' . $label->component" />
                                    @endforeach
                                </div>
                                <button type="button" class="favorite-toggle cursor-pointer"
                                        data-id="{{ $variant->id }}"
                                        data-favorite-url="{{ route('favorites.toggle', $variant) }}">
                                    @if($variant->is_favorite ?? false)
                                        @include('products.icons.heart-filled')
                                    @else
                                        @include('products.icons.heart-outline')
                                    @endif
                                </button>
                            </div>

                            {{-- Фото --}}
                            <a href="{{ route('catalog.variant', $variant->slug) }}" class="mb-3 block cursor-pointer">
                                <div class="w-full aspect-square max-w-[246px] mx-auto rounded-lg overflow-hidden bg-white flex items-center justify-center">
                                    <img src="{{ $variant->mainImage() }}" alt="{{ $variant->title }}"
                                         class="w-full h-full object-contain transition-transform duration-500 group-hover:scale-105">
                                </div>
                            </a>

                            {{-- Название --}}
                            <a href="{{ route('catalog.variant', $variant->slug) }}" class="mb-3 block grow cursor-pointer">
                                <h2 class="text-[15px] font-bold line-clamp-2 h-[42px] leading-tight text-[#231F20] hover:text-red-600 transition">
                                    {{ $variant->title }}
                                </h2>
                            </a>

                            {{-- Цена + кнопка --}}
                            <div class="grid grid-cols-2 gap-2 items-start">

                                <div class="min-h-[50px] flex flex-col justify-start">
                                    <div class="text-[30px] font-bold text-gray-900">
                                        {!! $variant->formattedPrice(28, 19) !!}
                                    </div>

                                    @if($variant->old_price > 0)
                                    <div class="flex items-center gap-1">
                                        <span class="text-gray-400 text-[15px] line-through decoration-gray-500 font-semibold">
                                            {!! $variant->formattedOldPrice(15, 15) !!}
                                        </span>
                                        @if($variant->discount_percent)
                                        <span class="text-red-600 text-[15px] font-bold">
                                            -{{ $variant->discount_percent }}%
                                        </span>
                                        @endif
                                    </div>
                                    @endif
                                </div>

                                @php
                                    // Теперь проверка работает универсально для всех (залогиненных и гостей) через сервис корзины
                                    $inCart = $cartService->has($variant->id);
                                    $isActiveForSale = $variant->isActiveForSale();
                                    $isAvailable = $isActiveForSale && $variant->available_stock > 0;
                                @endphp

                                @if(!$isAvailable)
                                <button type="button" disabled
                                    class="flex h-[40px] w-full cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 bg-gray-200 px-2 text-[13px] font-semibold text-gray-500">
                                    {{ $isActiveForSale ? 'Нет в наличии' : 'Снят с продажи' }}
                                </button>
                                @elseif($inCart)
                                <a href="{{ route('cart.index') }}"
                                    class="flex items-center justify-center w-full h-[40px] font-semibold rounded-lg border bg-white border-[#dc092e] text-[#dc092e] 
                                    hover:bg-[#dc092e] hover:text-white text-[15px] cursor-pointer transition-colors duration-300">
                                    В корзине
                                </a>
                                @else
                                <div class="text-right">
                                    <form action="{{ route('cart.add', $variant) }}" method="POST"
                                          data-cart-url="{{ route('cart.index') }}"
                                          data-cart-link-class="block text-center bg-white border border-[#dc092e] text-[#dc092e] font-semibold py-2 rounded-lg text-[15px] cursor-pointer hover:bg-[#dc092e] hover:text-white"
                                          class="mx-auto js-cart-add-form">
                                        @csrf
                                        <button class="w-full h-[40px] bg-[#dc092e] hover:bg-[#a80723] text-white font-semibold rounded-lg transition-colors duration-300 text-[15px]
                                        cursor-pointer">
                                            В корзину
                                        </button>
                                    </form>
                                </div>
                                @endif

                            </div>

                            {{-- Рейтинг --}}
                            <div class="flex items-center gap-2 text-sm mt-1">
                                <div class="flex items-center gap-1 [&_svg]:!h-[15px] [&_svg]:!w-[15px]">
                                    @if($variant->product->rating > 0)
                                        @include('products.icons.star')
                                    @else
                                        <span class="[&_svg]:!fill-white [&_svg]:!stroke-[#8c8c8c]">
                                            @include('products.icons.star-outline')
                                        </span>
                                    @endif
                                    <span class="font-semibold {{ $variant->product->rating > 0 ? 'text-[#ffb000]' : 'text-[#8c8c8c]' }}">
                                        {{ number_format($variant->product->rating, 1) }}
                                    </span>
                                </div>
                                <a href="{{ route('catalog.variant.reviews', $variant) }}"
                                   class="flex items-center gap-[2px] text-[#007eff] hover:text-[#0064cc] transition-all duration-200 [&_svg]:!h-[15px] [&_svg]:!w-[15px]">
                                    @include('products.icons.message')
                                    <span>
                                        {{ number_format($variant->product->reviews_count, 0, '.', ' ') }}
                                        {{ $variant->product->reviews_label }}
                                    </span>
                                </a>
                            </div>
                            {{-- <div class="flex items-center gap-3 text-sm pt-3">
                                <div class="flex items-center gap-1">
                                    <span class="text-yellow-400">@include('products.icons.star')</span>
                                    <span class="font-bold text-[#231F20]">4.8</span>
                                </div>
                                <div class="text-gray-400 flex items-center gap-1 text-[13px]">
                                    @include('products.icons.message')
                                    <span>12 отзывов</span>
                                </div>
                            </div> --}}

                        </div>

                    </div>
                @endforeach
            </div>
        </div>

        <div class="js-swiper-pagination rv-pagination"></div>

    </div>
</div>

@endif