@extends('admin.layouts.admin')

@section('header-title', 'Товары')

@section('content')
    <div class="mx-auto w-full max-w-[1500px]">
        <a href="{{ route('admin.products.create') }}"
           class="mb-5 inline-flex rounded-[6px] bg-[#007eff] px-4 py-2 text-[15px] text-white transition-colors hover:bg-[#0064cc]">
            Добавить товар
        </a>

        <form method="GET" action="{{ route('admin.products.index') }}" role="search"
              class="mb-5 flex w-full flex-wrap items-center gap-3">
            <div class="group relative w-full max-w-[560px]">
                <label for="product-search" class="sr-only">Поиск по названию товара</label>
                <input id="product-search" data-product-search-input type="text" name="search"
                       value="{{ $search }}" placeholder="Поиск по названию..."
                       class="h-12 w-full rounded-[10px] border border-[#bdbcbd] bg-white px-4 pr-20 text-[15px] text-[#231f20] outline-none transition-all focus:border-[#231f20]">
                <button type="button" data-product-search-clear
                        aria-label="Очистить поиск"
                        class="absolute right-12 top-1/2 flex h-8 w-8 -translate-y-1/2 cursor-pointer items-center justify-center text-[#bdbcbd] transition-all hover:text-[#231f20] focus:text-[#231f20] {{ $search === '' ? 'hidden' : '' }}">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" viewBox="0 0 18 18" aria-hidden="true">
                        <path stroke-width="2.5" stroke-linecap="round" d="M1 1L17 17M17 1L1 17"/>
                    </svg>
                </button>
                <button type="submit" aria-label="Начать поиск"
                        class="absolute right-3 top-1/2 flex h-8 w-8 -translate-y-1/2 cursor-pointer items-center justify-center text-[#231f20] transition-all">
                    <svg class="h-[22px] w-[22px]" viewBox="0 0 21 21" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle cx="8.5" cy="8.5" r="5.6" stroke-width="1.4"/>
                        <line x1="12.5" y1="12.5" x2="17.7" y2="17.7" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>

            <select name="subcategory"
                    class="h-12 min-w-[260px] rounded-[10px] border border-[#bdbcbd] bg-white px-4 text-[15px] text-[#231f20] outline-none focus:border-[#231f20]"
                    onchange="this.form.submit()">
                <option value="">Все подкатегории</option>
                @foreach($subcategories as $subcategory)
                    <option value="{{ $subcategory->id }}" @selected((string) request('subcategory') === (string) $subcategory->id)>
                        {{ $subcategory->parent->parent->title }} / {{ $subcategory->parent->title }} / {{ $subcategory->title }}
                    </option>
                @endforeach
            </select>
        </form>

        <div class="overflow-x-auto rounded-[10px] border border-[#e5e5e5] bg-white">
            <table class="w-full border-collapse text-left text-[15px]">
                <thead class="bg-[#f4f4f4]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">ID</th>
                        <th class="px-4 py-3 font-semibold">Название</th>
                        <th class="px-4 py-3 font-semibold">Подкатегория</th>
                        <th class="px-4 py-3 font-semibold">Статус</th>
                        <th class="px-4 py-3 font-semibold">Действия</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5]">
                    @forelse($products as $product)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">{{ $product->id }}</td>
                            <td class="px-4 py-3 text-left font-medium">{{ $product->title }}</td>
                            <td class="px-4 py-3">{{ $product->category?->title ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="{{ $product->is_active ? 'text-green-700' : 'text-gray-500' }}">
                                    {{ $product->is_active ? 'Активен' : 'Черновик' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-4">
                                    <a class="text-[#007eff] transition-colors hover:text-[#0064cc]"
                                       href="{{ route('admin.products.edit', $product) }}">Редактировать</a>

                                    @if($product->deleted_at)
                                        <form action="{{ route('admin.products.restore', $product->slug) }}" method="POST">
                                            @csrf
                                            <button class="text-blue-700 transition-colors hover:text-blue-900">Восстановить</button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.products.toggle-active', $product) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button class="{{ $product->is_active ? 'text-amber-700 hover:text-amber-900' : 'text-green-700 hover:text-green-900' }} transition-colors">
                                                {{ $product->is_active ? 'Скрыть товар и варианты' : 'Активировать товар' }}
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST"
                                              onsubmit="return confirm('Удалить товар?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-[#dc092e] transition-colors hover:text-[#a80723]">Удалить</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-[#6b6b6b]">Товаров пока нет.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">{{ $products->links() }}</div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('[role="search"]');
            const input = document.querySelector('[data-product-search-input]');
            const clearButton = document.querySelector('[data-product-search-clear]');
            if (!form || !input || !clearButton) return;

            input.addEventListener('input', function () {
                clearButton.classList.toggle('hidden', input.value.length === 0);
            });
            clearButton.addEventListener('click', function () {
                input.value = '';
                form.requestSubmit();
            });
        });
    </script>
@endsection
