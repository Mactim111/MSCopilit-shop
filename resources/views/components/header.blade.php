<header class="bg-white">
    <div class="max-w-[1500px] mx-auto h-[72px] flex items-center justify-between gap-6">

        {{-- ЛОГОТИП --}}
        <!-- <a href="/" class="text-3xl font-bold text-red-600 whitespace-nowrap">
            MyShop
        </a> -->
        <a href="/">
            @include('products.icons.my-shop-big')
        </a>

        {{-- ЦЕНТР: КАТАЛОГ + ПОИСК --}}
        <div class="flex items-center flex-1 gap-5">

            <button id="catalog-toggle"
                    class="flex items-center gap-1 pl-2.5 pr-5 py-2 bg-[#dc092e] hover:bg-[#a80723] transition-colors duration-300 cursor-pointer
                    text-white rounded-[10px] w-[120px] h-[47px]">

                <div class="relative w-8 h-8 shrink-0">
                    <span id="catalog-icon-open"
                        class="absolute inset-0 flex items-center justify-center">☰</span>

                    <span id="catalog-icon-close"
                        class="absolute inset-0 hidden flex items-center justify-center">✕</span>
                </div>

                <span class="shrink-0 font-semibold">Каталог</span>
            </button>

            @include('components.mega-menu')


            {{-- Поиск --}}
            <div class="relative flex-1" data-search-container>
                <form method="GET" action="{{ route('search.results') }}"
                        class="flex h-[47px] items-center"
                        data-search-form
                        data-search-suggestions-url="{{ route('search.suggestions') }}"
                        data-search-history-clear-url="{{ auth()->check() ? route('search.history.clear') : '' }}"
                        data-search-from="{{ $searchFrom ?? '' }}"
                        data-search-home-url="{{ route('home') }}">
                    <input type="hidden" name="submitted" value="1">
                    <input type="hidden" name="from" value="{{ $searchFrom ?? '' }}">
                    <div class="relative h-full w-full">
                        <input type="text"
                            name="search"
                            value="{{ request('search') }}"
                            maxlength="150"
                            {{-- required --}}
                            placeholder="Поиск товаров..."
                            autocomplete="off"
                            aria-controls="search-window"
                            aria-expanded="false"
                            class="h-full w-full rounded-[10px] border border-[#bdbcbd] py-3 pl-4 pr-[140px] text-[15px] outline-none focus:border-[#231f20]"
                            data-search-input>

                        <button type="button"
                                aria-label="Очистить поисковый запрос"
                                class="{{ request('search') ? '' : 'hidden' }} absolute right-[74px] top-1/2 -translate-y-1/2 cursor-pointer text-[#a9a7a8] transition-colors hover:text-[#231f20]"
                                data-search-clear>
                            <svg viewBox="0 0 18 18" width="18" height="18" fill="none" aria-hidden="true">
                                <path d="M1 1l16 16M17 1L1 17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </button>

                        <button type="submit"
                                aria-label="Найти"
                                class="absolute right-[16px] top-1/2 -translate-y-1/2 cursor-pointer text-[#231f20] transition-colors hover:text-[#dc092e]"
                                data-search-submit>
                            @include('products.icons.search-big-icon')
                        </button>
                    </div>
                </form>

                @include('components.search-window')
            </div>

        </div>

        {{-- ПРАВЫЕ ИКОНКИ --}}
        <div class="flex items-center gap-8 ml-4">

            {{-- Избранное --}}
            <a href="{{ route('profile.favorites') }}" class="hover:text-red-600 flex flex-col items-center ">
                @php
                    $favoriteCount = auth()->check()
                        ? auth()->user()->favorites()->count()
                        : 0;
                @endphp

                <div class="relative">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 stroke-black fill-white" viewBox="0 0 24 24">
                        <path stroke-width="2" d="M12 21s-6.7-4.35-10-9.14C-1.5 7.5 1.5 2 6.5 2c2.54 0 4.5 2 5.5 3 1-1 3-3 5.5-3C22.5 2 25.5 7.5 22 11.86 18.7 16.65 12 21 12 21z" />
                    </svg>

                    <span id="favorite-count-badge"
                          class="absolute top-[-2px] -right-2 flex items-center justify-center
                                    min-w-[18px] h-[18px] bg-[#DC092E] text-white text-[9px]
                                    font-bold rounded-full leading-none z-10 {{ $favoriteCount > 0 ? '' : 'hidden' }}">
                        {{ $favoriteCount > 99 ? '99+' : $favoriteCount }}
                    </span>
                </div>
                <span class="text-[12px]">Избранное</span>
            </a>

            {{-- Профиль --}}
            @auth
            <details class="relative" data-profile-dropdown>
                <summary class="list-none cursor-pointer flex flex-col items-center  [&::-webkit-details-marker]:hidden"
                         aria-haspopup="true" aria-expanded="false">
                    <img src="{{ auth()->user()->avatar_url }}"
                        class="w-6 h-6 rounded-full object-cover border border-gray-300">
                    <span class="text-[12px]">{{ auth()->user()->name }}</span>
                </summary>

                <div class="pointer-events-none absolute right-[-20px] top-full z-50 translate-y-[-6px] pt-3 opacity-0 transition-[opacity,transform] duration-200 ease-out"
                     data-profile-dropdown-panel>
                    <div class="w-56 rounded-lg border border-gray-200 bg-white py-2 shadow-lg text-[13px]">

                        <div class="border-b border-gray-200 px-4 py-2">
                            <p class="font-semibold">{{ auth()->user()->name }}</p>
                            <p class="text-[13px] text-gray-600">{{ auth()->user()->email }}</p>
                        </div>

                        <a href="{{ route('profile') }}"
                           class="flex items-center gap-3 px-4 py-3 transition hover:bg-gray-100">
                            <i data-lucide="settings"></i>
                            Личные данные
                        </a>

                        <a href="{{ route('profile.orders') }}"
                           class="flex items-center gap-3 px-4 py-3 transition hover:bg-gray-100">
                            <i data-lucide="settings"></i>
                            Мои заказы
                        </a>

                        <a href="{{ route('profile.addresses') }}"
                           class="flex items-center gap-3 px-4 py-3 transition hover:bg-gray-100">
                            <i data-lucide="settings"></i>
                            Адрес доставки
                        </a>

                        <a href="{{ route('profile.favorites') }}"
                           class="flex items-center gap-3 px-4 py-3 transition hover:bg-gray-100">
                            <i data-lucide="settings"></i>
                            Избранное
                        </a>

                        <a href="{{ route('profile.reviews') }}"
                           class="flex items-center gap-3 px-4 py-3 transition hover:bg-gray-100">
                            <i data-lucide="settings"></i>
                            Мои отзывы
                        </a>

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-gray-100">
                                <i data-lucide="log-out"></i>
                                Выход
                            </button>
                        </form>
                    </div>
                </div>
            </details>
            @else
            <button type="button"
                    data-auth-modal-trigger="login"
                    class="hover:text-red-600 flex flex-col items-center cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24">
                    <path stroke-width="1.5" stroke="currentColor"
                        d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
                <span class="text-[12px]">Войти</span>
            </button>
            @endauth

            {{-- Корзина --}}
            @php
                // Внедряем сервис, чтобы узнать количество (так как это Header, он должен быть доступен везде)
                $cartCount = app(App\Services\CartService::class)->count();
            @endphp

            <a href="{{ route('cart.index') }}" class="hover:text-red-600 flex items-center flex-col relative">
                {{-- Обертка для иконки, чтобы позиционировать цифру --}}
                <div class="relative">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-cart3 text-xl font-semibold" viewBox="0 0 16 16">
                        <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .49.598l-1 5a.5.5 0 0 1-.465.401l-9.397.472L4.415 11H13a.5.5 0 0 1 0 1H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l.84 4.479 9.144-.459L13.89 4zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2" />
                    </svg>

                    {{-- Кружок с цифрой (появляется только если товаров > 0) --}}
                    <span id="cart-count-badge"
                          class="absolute top-[-2px] -right-2 flex items-center justify-center
                                    min-w-[18px] h-[18px] bg-[#DC092E] text-white text-[9px] 
                                    font-bold rounded-full leading-none z-10 {{ $cartCount > 0 ? '' : 'hidden' }}">
                        {{ $cartCount > 99 ? '99+' : $cartCount }}
                    </span>
                </div>
                <span class="text-[10px]">Корзина</span>
            </a>

        </div>

    </div>
</header>
