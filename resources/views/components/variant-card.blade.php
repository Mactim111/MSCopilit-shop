@props(['variant', 'isFavorite' => false])

@php
    $product = $variant->product;
@endphp

<div class="w-[287px] h-[470px] border border-gray-200 rounded-xl p-[12px]
            shadow-md shadow-gray-200/50 hover:shadow-lg hover:shadow-gray-300/60
            backdrop-blur-sm transition bg-white flex flex-col">

    {{-- Верхний блок: лейблы + избранное --}}
    <div class="flex justify-between items-center mb-3">
        <div class="flex gap-2">
            @foreach($variant->labels as $label)
                <x-dynamic-component :component="'labels.' . $label->component" />
            @endforeach
        </div>

        <button type="button" class="favorite-toggle cursor-pointer"
                data-id="{{ $variant->id }}"
                data-favorite-url="{{ route('favorites.toggle', $variant) }}">
            @if($isFavorite)
                @include('products.icons.heart-filled')
            @else
                @include('products.icons.heart-outline')
            @endif
        </button>
    </div>

    {{-- Фото --}}
    <a href="{{ route('catalog.variant', $variant->slug) }}" class="mb-3">
        <div class="w-[246px] h-[246px] mx-auto rounded-lg overflow-hidden bg-gray-100">
            <img src="{{ $variant->mainImage() }}"
                 alt="{{ $variant->title }}"
                 class="w-full h-full object-cover transition-transform duration-300 hover:scale-105">
        </div>
    </a>

    {{-- Название --}}
    <a href="{{ route('catalog.variant', $variant->slug) }}" class="mb-3">
        <h2 class="text-base font-semibold line-clamp-2 h-[48px] text-[15px]">
            {{ $variant->title }}
        </h2>
    </a>

    {{-- Цена + кнопка --}}
    <div class="grid grid-cols-2 gap-3 items-start">

        {{-- Цена --}}
        <div class="min-h-[60px] flex flex-col justify-start w-[122px]">
            <div class="font-bold text-gray-900 text-[26px]">
                {!! $variant->formattedPrice(28, 19) !!}
            </div>

            @if($variant->old_price > $variant->price)
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-gray-400 line-through decoration-gray-400 text-[15px]">
                        {!! $variant->formattedOldPrice(15, 15) !!}
                    </span>

                    @if($variant->discountPercent())
                        <span class="text-red-600 font-semibold text-[15px]">
                            -{{ $variant->discountPercent() }}%
                        </span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Кнопка --}}
        <div class="w-full flex items-center justify-center">
            @php
                use App\Models\CartItem;
                use Illuminate\Support\Facades\Auth;

                $inCart = CartItem::where('user_id', Auth::id())
                    ->where('product_variant_id', $variant->id)
                    ->exists();
            @endphp

            @if($inCart)
                <a href="{{ route('cart.index') }}"
                   class="w-[122px] h-[40px] block text-center bg-white border border-[#dc092e] text-[#dc092e] font-semibold px-2 py-1 rounded-lg transition cursor-pointer">
                    В корзине
                </a>
            @else
                <form action="{{ route('cart.add', $variant) }}" method="POST">
                    @csrf
                    <button class="w-[122px] h-[40px] text-center bg-[#dc092e] hover:bg-[#a80723] text-white font-semibold px-2 py-1 rounded-lg transition cursor-pointer">
                        В корзину
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Рейтинг --}}
    <div class="flex items-center gap-4 text-sm">
        <div class="flex items-center gap-1">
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

        <a href="{{ route('catalog.variant', $variant->slug) }}"
           class="flex items-center gap-[2px] text-[#007eff] hover:text-[#0064cc] transition-all duration-200">
            @include('products.icons.message')
            <span>
                {{ number_format($product->reviews_count, 0, '.', ' ') }}
                {{ $product->reviews_label }}
            </span>
        </a>
    </div>
</div>
