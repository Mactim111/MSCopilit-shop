@props(['variant', 'isFavorite' => false])

@php
    $product = $variant->product;
    use App\Models\CartItem;
    use Illuminate\Support\Facades\Auth;
    // Внедряем сервис корзины прямо в шаблон
    $cartService = app(App\Services\CartService::class);
    $available = $variant->available_stock;
    $isActiveForSale = $variant->isActiveForSale();
    $isAvailable = $isActiveForSale && $available > 0;
@endphp

<div data-favorite-card
     class="relative w-full bg-white border border-gray-100 rounded-lg
    shadow-[0_2px_8px_rgba(0,0,0,0.20)]
    transition-all duration-200
    hover:shadow-[0_6px_20px_rgba(0,0,0,0.28)]
    hover:border-gray-200
    focus-visible:shadow-[0_6px_20px_rgba(0,0,0,0.28)]
    focus-visible:border-gray-200
    focus-visible:outline-none
    px-[30px] py-[14px] flex mb-[16px]">

    {{-- Колонка 1: фото --}}
    <div class="w-[327px] min-h-[302px] flex items-center justify-center">
        <div class="w-[260px] h-[260px] rounded-lg overflow-hidden bg-gray-100 cursor-pointer">
            <a href="{{ route('catalog.variant', $variant->slug) }}">
                <img src="{{ $variant->mainImage() }}"
                     alt="{{ $variant->title }}"
                     class="w-full h-full object-cover">
            </a>
        </div>
    </div>

    {{-- Колонка 2 --}}
    <div class="w-[436px] min-h-[302px] pl-[8px] pr-[65px] flex flex-col">

        {{-- Название --}}
        <a href="{{ route('catalog.variant', $variant->slug) }}" class="block mb-[2px] cursor-pointer ">
            <div class="w-[364px] min-h-[40px] text-[15px] font-bold text-[#231F20]">
                {{ $variant->title }}
            </div>
        </a>

        {{-- Код товара --}}
        <div class="h-[21px] text-[14px] text-gray-600 mb-1">
            Код товара: {{ $variant->article }}
        </div>

        <hr class="border-t border-dashed border-gray-300 mb-2">

        {{-- Описание --}}
        <div class="w-[364px] min-h-full text-[14px] text-gray-700 pb-[5px]">
            {!! $variant->formatted_excerpt !!}
            <hr class="border-t border-dashed border-gray-300 mt-[10px]">
        </div>

        
    </div>

    {{-- Колонка 3 --}}
    <div class="w-[327px] min-h-[302px] pl-[35px] flex flex-col justify-between">

        {{-- Лейбл + рейтинг --}}
        <div class="flex justify-between items-center mb-3 mt-1">
            <div class="flex gap-2">
                @foreach($variant->labels as $label)
                    <x-dynamic-component :component="'labels.' . $label->component" />
                @endforeach
            </div>

            <div class="flex items-center gap-2 text-sm">
                <div class="flex items-center gap-1 [&_svg]:!h-[15px] [&_svg]:!w-[15px]">
                    @if($product->rating > 0)
                        @include('products.icons.star')
                    @else
                        <span class="[&_svg]:!fill-white [&_svg]:!stroke-[#8c8c8c]">
                            @include('products.icons.star-outline')
                        </span>
                    @endif
                    <span class="font-semibold {{ $product->rating > 0 ? 'text-[#ffb000]' : 'text-[#8c8c8c]' }}">
                        {{ number_format($product->rating, 1) }}
                    </span>
                </div>
                <div>
                    <a href="{{ route('catalog.variant.reviews', $variant) }}"
                       class="flex items-center gap-[2px] text-[#007EEF] hover:text-[#0064cc] transition-all duration-200 [&_svg]:!h-[15px] [&_svg]:!w-[15px]">
                        @include('products.icons.message')
                        <span>
                            {{ number_format($product->reviews_count, 0, '.', ' ') }}
                            {{ $product->reviews_label }}
                        </span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Цена --}}
        <div class="mb-4">
            <div class="text-3xl font-bold text-gray-900">
                {!! $variant->formattedPrice(28, 17) !!}
            </div>

            @if($variant->old_price > 0)
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-gray-400 text-sm line-through decoration-gray-400">
                        {!! $variant->formattedOldPrice(15, 15) !!}
                    </span>

                    @if($variant->discount_percent)
                        <span class="text-red-600 text-sm font-semibold">
                            -{{ $variant->discount_percent }}%
                        </span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Кнопки --}}
        <div class="grid grid-cols-5 gap-3 mb-3">

            <div class="col-span-4">
                @php
                    // Теперь проверка работает универсально для всех (залогиненных и гостей) через сервис корзины
                    $inCart = $cartService->has($variant->id);
                @endphp

                @if(!$isAvailable)
                    <button disabled
                            class="w-full bg-gray-200 text-gray-500 font-semibold py-2 rounded-lg cursor-not-allowed">
                        {{ $isActiveForSale ? 'Нет в наличии' : 'Снят с продажи' }}
                    </button>
                @elseif($inCart)
                    <a href="{{ route('cart.index') }}"
                       class="block text-center bg-white border border-[#dc092e] text-[#dc092e] font-semibold py-2 rounded-lg text-[15px] transition-colors duration-300 cursor-pointer
                       hover:bg-[#dc092e] hover:text-white">
                        В корзине
                    </a>
                @else
                    <form action="{{ route('cart.add', $variant) }}" method="POST"
                          data-cart-url="{{ route('cart.index') }}"
                          data-cart-link-class="block text-center bg-white border border-red-600 text-red-600 font-semibold py-2 rounded-lg text-[15px] transition-colors duration-300 cursor-pointer hover:bg-red-600 
                          hover:text-white"
                          class="js-cart-add-form">
                        @csrf
                        <button class="w-full bg-[#dc092e] hover:bg-[#a80723] text-white font-semibold py-2 rounded-lg text-[15px] transition-colors duration-300 cursor-pointer">
                            В корзину
                        </button>
                    </form>
                @endif
            </div>

            <div class="col-span-1 flex justify-center items-center">
                {{-- Кнопка избранного --}}
                <button type="button"
                        class="favorite-toggle cursor-pointer"
                        data-id="{{ $variant->id }}"
                        data-favorite-url="{{ route('favorites.toggle', $variant) }}">
                    @if($isFavorite)
                        @include('products.icons.heart-filled')
                    @else
                        @include('products.icons.heart-outline')
                    @endif
                </button>
            </div>
        </div>

        {{-- Наличие --}}

        @if(!$isActiveForSale)
            <div class="bg-gray-100 text-gray-600 text-sm font-semibold px-3 py-2 mb-3 rounded">
                Снят с продажи
            </div>
        @elseif($available > 5)
            <div class="bg-green-100 text-green-700 text-sm font-semibold px-3 mb-3 py-2 rounded">
                В наличии
            </div>
        @elseif($available > 0 && $available <= 5)
            <div class="bg-blue-100 text-blue-700 text-sm font-semibold px-3 py-2 mb-3 rounded">
                Товар заканчивается
            </div>
        @else
            <div class="bg-red-100 text-red-700 text-sm font-semibold px-3 py-2 mb-3 rounded">
                Товар закончился
            </div>
        @endif

    </div>

</div>
