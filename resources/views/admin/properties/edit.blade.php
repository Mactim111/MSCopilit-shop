@extends('admin.layouts.admin')

@section('header-title', 'Редактировать свойство')

@section('content')
    <div class="mx-auto w-full max-w-[800px]">
        <h1 class="mb-5 text-[26px] font-semibold leading-none text-[#231f20]">Редактировать свойство</h1>

        <form action="{{ route('admin.properties.update', $property) }}" method="POST"
              class="rounded-[10px] border border-[#e5e5e5] bg-white p-6">
            @csrf
            @method('PUT')

            <label for="property-title" class="mb-2 block text-[15px] font-medium text-[#231f20]">Название</label>
            <input id="property-title" type="text" name="title" value="{{ old('title', $property->title) }}" required
                   class="mb-2 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
            @error('title')
                <p class="mb-4 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <p class="mb-5 text-sm text-[#6b6b6b]">Slug: <span class="font-medium">{{ $property->slug }}</span></p>

            <label for="property-type" class="mb-2 block text-[15px] font-medium text-[#231f20]">Тип виджета</label>
            <select id="property-type" name="type" class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]" required>
                @foreach(['checkbox' => 'Checkbox', 'radio' => 'Radio', 'range' => 'Range', 'toggle' => 'Toggle'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $property->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <label class="mb-5 flex items-center gap-2 text-[15px] text-[#231f20]">
                <input type="checkbox" name="used_for_filters" value="1" @checked(old('used_for_filters', $property->used_for_filters))>
                Показывать в фильтрах
            </label>

            <label for="property-position" class="mb-2 block text-[15px] font-medium text-[#231f20]">Позиция в фильтрах</label>
            <input id="property-position" type="number" min="0" name="position_in_filters"
                   value="{{ old('position_in_filters', $property->position_in_filters) }}"
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="property-step" class="mb-2 block text-[15px] font-medium text-[#231f20]">Шаг range</label>
                    <input id="property-step" type="number" min="0.0001" step="0.0001" name="step"
                           value="{{ old('step', $property->step) }}"
                           class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
                </div>
                <div>
                    <label for="property-digits" class="mb-2 block text-[15px] font-medium text-[#231f20]">Знаков после запятой</label>
                    <input id="property-digits" type="number" min="0" max="4" name="digits"
                           value="{{ old('digits', $property->digits) }}"
                           class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
                </div>
            </div>

            <label for="property-excerpt" class="mb-2 block text-[15px] font-medium text-[#231f20]">Описание</label>
            <textarea id="property-excerpt" name="excerpt" rows="4"
                      class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">{{ old('excerpt', $property->excerpt) }}</textarea>

            <div class="mb-5 flex items-center justify-between">
                <div>
                    <button type="submit"
                            class="rounded-[6px] bg-[#007eff] px-5 py-2 text-[15px] text-white transition-colors hover:bg-[#0064cc]">
                        Сохранить
                    </button>
                </div>
                <a href="{{ route('admin.properties.index') }}"
                   class="text-[#007eff] transition-colors hover:text-[#0064cc]">Назад к списку</a>
            </div>
        </form>

        <div class="mt-6 rounded-[10px] border border-[#e5e5e5] bg-white p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-[20px] font-semibold text-[#231f20]">Опции свойства</h2>
                <a href="{{ route('admin.properties.options.create', $property) }}"
                   class="text-[16px] text-[#007eff] transition-colors hover:text-[#0064cc]">Добавить опцию</a>
            </div>

            <table class="w-full border-collapse text-left text-[15px]">
                <thead class="bg-[#f4f4f4]">
                    <tr>
                        <th class="px-3 py-2">ID</th>
                        <th class="px-3 py-2">Значение</th>
                        <th class="px-3 py-2">Slug</th>
                        <th class="px-3 py-2">Статус</th>
                        <th class="px-3 py-2">Действия</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5]">
                    @forelse($property->options as $option)
                        <tr>
                            <td class="px-3 py-3">{{ $option->id }}</td>
                            <td class="px-3 py-3">{{ $option->value }}</td>
                            <td class="px-3 py-3 text-[#6b6b6b]">{{ $option->slug }}</td>
                            <td class="px-3 py-3">
                                {{ $option->deleted_at ? 'Удалено' : 'Активно' }}
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex flex-wrap gap-3">
                                    @if($option->deleted_at)
                                        <form action="{{ route('admin.properties.options.restore', [$property, $option->id]) }}" method="POST">
                                            @csrf
                                            <button class="text-blue-700">Восстановить</button>
                                        </form>
                                    @else
                                        <a class="text-[#007eff] hover:text-[#0064cc]"
                                           href="{{ route('admin.properties.options.edit', [$property, $option]) }}">Редактировать</a>
                                        <form action="{{ route('admin.properties.options.destroy', [$property, $option]) }}" method="POST"
                                              onsubmit="return confirm('Удалить опцию свойства?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-[#dc092e]">Удалить</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-5 text-center text-[#6b6b6b]">Опций пока нет.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
