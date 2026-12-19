<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Админ-панель')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

{{-- Единый fixed-контейнер сообщений для административного интерфейса. --}}
<div id="flash-messages" class="fixed top-[24px] left-1/2 -translate-x-1/2 z-[60]
                                    w-[min(600px,calc(100vw-32px))] pointer-events-none">
    <div class="w-full">
        @php
            $flashType = session('error') ? 'error' : (session('success') ? 'success' : null);
            $flashMessage = $flashType ? session($flashType) : null;
            $isRemovalMessage = is_string($flashMessage) && preg_match('/удал|снят/i', $flashMessage);
        @endphp
        @if($flashMessage)
            <div data-flash-message
                 data-flash-type="{{ $isRemovalMessage ? 'removal' : $flashType }}"
                 class="pointer-events-auto relative p-3 pr-10 rounded text-center shadow-lg
                        {{ $isRemovalMessage || $flashType === 'error' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}
                        transition-opacity duration-300">
                <span>{{ $flashMessage }}</span>
                <button type="button" data-dismiss-flash aria-label="Закрыть сообщение"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-xl leading-none opacity-60 hover:opacity-100 cursor-pointer">
                    &times;
                </button>
            </div>
        @endif
    </div>
</div>

    <div class="min-h-screen">

        <!-- SIDEBAR -->
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-40 h-screen w-64 overflow-y-auto bg-gray-900 text-gray-100 transition-all duration-300 flex flex-col">

            <!-- Логотип -->
            <div class="p-6 text-xl font-bold tracking-wide">
                <span id="logo-full">Админ-панель</span>
                <span id="logo-mini" class="hidden">A</span>
            </div>

            <!-- Меню -->
            <nav class="flex-1 px-3 space-y-1">

                <a href="{{ route('admin.dashboard') }}"
                    class="menu-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    @include('admin.svg.home')
                    <span class="menu-text">Главная</span>
                </a>

                <a href="#"
                    class="menu-item">
                    @include('admin.svg.brands')
                    <span class="menu-text">Бренды</span>
                </a>

                <a href="{{ route('admin.products.index') }}"
                    class="menu-item {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                    @include('admin.svg.package')
                    <span class="menu-text">Товары</span>
                </a>

                <a href="#" class="menu-item">
                    @include('admin.svg.layers')
                    <span class="menu-text">Товарные предложения</span>
                </a>

                <a href="{{ route('admin.categories.index') }}"
                    class="menu-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                    @include('admin.svg.folder')
                    <span class="menu-text">Категории</span>
                </a>

                <a href="{{ route('admin.properties.index') }}"
                    class="menu-item {{ request()->routeIs('admin.properties.*') ? 'active' : '' }}">
                    @include('admin.svg.properties')
                    <span class="menu-text">Свойства</span>
                </a>

                <a href="{{ route('admin.property-options.index') }}"
                    class="menu-item {{ request()->routeIs('admin.property-options.*') ? 'active' : '' }}">
                    @include('admin.svg.property-options')
                    <span class="menu-text">Опции (значения) свойств</span>
                </a>

                <a href="{{ route('admin.orders.index') }}"
                    class="menu-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                    @include('admin.svg.cart')
                    <span class="menu-text">Заказы</span>
                </a>

                <a href="#" class="menu-item">
                    @include('admin.svg.users')
                    <span class="menu-text">Пользователи</span>
                </a>

                <a href="{{ route('admin.reviews.index') }}"
                    class="menu-item {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                    @include('admin.svg.reviews')
                    <span class="menu-text">Отзывы</span>
                </a>

            </nav>

            <!-- Разделитель -->
            <div class="border-t border-gray-700 my-2"></div>

            <!-- Вернуться в магазин -->
            <div class="p-3">
                <a href="{{ route('home') }}" class="menu-item">
                    @include('admin.svg.arrow-left')
                    <span class="menu-text">Вернуться в магазин</span>
                </a>
            </div>

        </aside>

        <!-- КНОПКА СВОРАЧИВАНИЯ -->
        <button id="toggleSidebar"
            class="fixed z-50 bg-gray-800 text-white w-10 h-10 rounded-full shadow
                   flex items-center justify-center hover:bg-gray-700 transition"
            style="bottom: 33vh; left: calc(16rem - 20px);">
            @include('admin.svg.chevron-left')
        </button>

        <!-- MAIN CONTENT -->
        <div id="admin-main" class="ml-64 flex min-w-0 flex-col transition-[margin] duration-300">

            <!-- HEADER -->
            @php
                $adminBackUrl = null;
                $sectionBackUrl = trim((string) $__env->yieldContent('back-url'));
                if ($sectionBackUrl !== '') {
                    $adminBackUrl = $sectionBackUrl;
                } else {
                    $referrer = trim((string) request()->header('referer', ''));
                    $currentHost = parse_url(url('/'), PHP_URL_HOST);
                    $referrerHost = $referrer !== '' ? parse_url($referrer, PHP_URL_HOST) : null;
                    $referrerPath = $referrer !== '' ? parse_url($referrer, PHP_URL_PATH) : null;

                    if (
                        $referrer !== ''
                        && $referrerHost === $currentHost
                        && str_starts_with((string) $referrerPath, '/admin/')
                        && $referrer !== request()->fullUrl()
                    ) {
                        $adminBackUrl = $referrer;
                    }
                }
            @endphp
            <header class="bg-gray-100 shadow px-6 py-4 flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-800">
                    @yield('header-title', 'Раздел')
                </h1>

                <div class="flex items-center gap-4">
                    @if($adminBackUrl)
                        <a href="{{ $adminBackUrl }}"
                           aria-label="Назад"
                           title="Назад"
                           class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full text-[#007eff] transition-colors hover:text-[#0064cc]"
                           data-admin-back>
                            @include('admin.svg.arrow-left')
                        </a>
                    @endif

                    <!-- Аватар -->
                    <details class="relative">
                    <summary class="list-none cursor-pointer flex items-center  [&::-webkit-details-marker]:hidden">
                        <img src="{{ auth()->user()->avatar_url }}" class="w-10 h-10 rounded-full object-cover border">
                    </summary>

                    <div class="absolute right-0 mt-3 w-56 bg-white shadow-lg rounded-lg border py-2 z-50">

                        <div class="px-4 py-2 border-b">
                            <p class="font-semibold">{{ auth()->user()->name }}</p>
                            <p class="text-sm text-gray-600">{{ auth()->user()->email }}</p>
                        </div>

                        <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-100 transition">
                            <i data-lucide="settings"></i>
                            Настройки
                        </a>

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="w-full flex items-center gap-3 px-4 py-3 hover:bg-gray-100 transition text-left">
                                <i data-lucide="log-out"></i>
                                Выход
                            </button>
                        </form>

                    </div>
                </details>
                </div>

            </header>

            <!-- CONTENT -->
            <main class="p-6">
                @yield('content')
            </main>

        </div>

    </div>

    <script>
        // Закрытие dropdown при клике вне <details>
        document.addEventListener('click', function(e) {
            const details = document.querySelector('details');

            if (!details) return;

            // если клик вне details — закрываем
            if (!details.contains(e.target)) {
                details.removeAttribute('open');
            }
        });
    

        // --- JS toast for fetch actions ---
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `fixed left-1/2 top-4 -translate-x-1/2 
                px-6 py-3 rounded-lg shadow-lg z-[9999] text-white 
                ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}
                transition-opacity duration-500`;
            toast.textContent = message;

            document.body.appendChild(toast);

            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 500);
            }, 3000);
        }


        // --- Sidebar toggle logic ---
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('toggleSidebar');
        const adminMain = document.getElementById('admin-main');
        const logoFull = document.getElementById('logo-full');
        const logoMini = document.getElementById('logo-mini');

        toggleBtn.addEventListener('click', () => {
            const collapsed = sidebar.classList.toggle('collapsed');

            if (collapsed) {
                adminMain.classList.replace('ml-64', 'ml-20');
                logoFull.classList.add('hidden');
                logoMini.classList.remove('hidden');
                toggleBtn.style.left = 'calc(5rem - 20px)';
                toggleBtn.innerHTML = `{!! trim(preg_replace('/\s+/', ' ', view('admin.svg.chevron-right')->render())) !!}`;
            } else {
                adminMain.classList.replace('ml-20', 'ml-64');
                logoMini.classList.add('hidden');
                logoFull.classList.remove('hidden');
                toggleBtn.style.left = 'calc(16rem - 20px)';
                toggleBtn.innerHTML = `{!! trim(preg_replace('/\s+/', ' ', view('admin.svg.chevron-left')->render())) !!}`;
            }
        });
    </script>


</body>

</html>