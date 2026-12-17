@extends('admin.layouts.admin')

@section('header-title', 'Свойства')

@section('content')
    <div class="mx-auto w-full max-w-[1500px]">
        <a href="{{ route('admin.properties.create') }}"
           class="mb-5 inline-flex rounded-[6px] bg-[#007eff] px-4 py-2 text-[15px] text-white transition-colors hover:bg-[#0064cc]">
            Добавить свойство
        </a>

        <form method="GET" action="{{ route('admin.properties.index') }}" role="search"
              class="mb-5 w-full max-w-[560px]">
            <label for="property-search" class="sr-only">Поиск по названию свойства</label>
            <div class="group relative">
                <input id="property-search" data-property-search-input type="text" name="search"
                       value="{{ $search }}" placeholder="Поиск по названию или slug..."
                       class="h-12 w-full rounded-[10px] border border-[#bdbcbd] bg-white px-4 pr-20 text-[15px] text-[#231f20] outline-none transition-all focus:border-[#231f20]">

                <button type="button" data-property-search-clear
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
        </form>

        <div class="overflow-x-auto rounded-[10px] border border-[#e5e5e5] bg-white">
            <table class="w-full border-collapse text-left text-[15px]">
                <thead class="bg-[#f4f4f4]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">ID</th>
                        <th class="px-4 py-3 font-semibold">Название</th>
                        <th class="px-4 py-3 font-semibold">Slug</th>
                        <th class="px-4 py-3 font-semibold">Тип</th>
                        <th class="px-4 py-3 font-semibold">Опции</th>
                        <th class="px-4 py-3 font-semibold">Статус</th>
                        <th class="px-4 py-3 font-semibold">Действия</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5]">
                    @forelse($properties as $property)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">{{ $property->id }}</td>
                            <td class="px-4 py-3 font-medium">{{ $property->title }}</td>
                            <td class="px-4 py-3 text-[#6b6b6b]">{{ $property->slug }}</td>
                            <td class="px-4 py-3">{{ $property->type }}</td>
                            <td class="px-4 py-3">{{ $property->options_count }}</td>
                            <td class="px-4 py-3">
                                <span class="{{ $property->deleted_at ? 'text-gray-500' : 'text-green-700' }}">
                                    {{ $property->deleted_at ? 'Удалено' : 'Активно' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-4">
                                    @if($property->deleted_at)
                                        <form action="{{ route('admin.properties.restore', $property->id) }}" method="POST">
                                            @csrf
                                            <button class="text-blue-700 transition-colors hover:text-blue-900">Восстановить</button>
                                        </form>
                                    @else
                                        <a class="text-[#007eff] transition-colors hover:text-[#0064cc]"
                                           href="{{ route('admin.properties.edit', $property) }}">Редактировать</a>
                                        <form action="{{ route('admin.properties.destroy', $property) }}" method="POST"
                                              onsubmit="return confirm('Удалить свойство?')">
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
                            <td colspan="7" class="px-4 py-6 text-center text-[#6b6b6b]">
                                {{ $search !== '' ? 'По вашему запросу ничего не найдено.' : 'Свойств пока нет.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">{{ $properties->links() }}</div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('[role="search"]');
            const input = document.querySelector('[data-property-search-input]');
            const clearButton = document.querySelector('[data-property-search-clear]');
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
