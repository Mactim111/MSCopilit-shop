@extends('admin.layouts.admin')

@section('header-title', 'Создать свойство')

@section('content')
    <div class="mx-auto w-full max-w-[800px]">
        <h1 class="mb-5 text-[26px] font-semibold leading-none text-[#231f20]">Создать свойство</h1>

        <form action="{{ route('admin.properties.store') }}" method="POST"
              class="rounded-[10px] border border-[#e5e5e5] bg-white p-6">
            @csrf

            <label for="property-title" class="mb-2 block text-[15px] font-medium text-[#231f20]">Название</label>
            <input id="property-title" type="text" name="title" value="{{ old('title') }}" required
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
            @error('title')
                <p class="mb-4 -mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <label for="property-type" class="mb-2 block text-[15px] font-medium text-[#231f20]">Тип виджета</label>
            <select id="property-type" name="type" class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]" required>
                @foreach(['checkbox' => 'Checkbox', 'radio' => 'Radio', 'range' => 'Range', 'toggle' => 'Toggle'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', 'checkbox') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <label class="mb-5 flex items-center gap-2 text-[15px] text-[#231f20]">
                <input type="checkbox" name="used_for_filters" value="1" @checked(old('used_for_filters', true))>
                Показывать в фильтрах
            </label>

            <label for="property-position" class="mb-2 block text-[15px] font-medium text-[#231f20]">Позиция в фильтрах</label>
            <input id="property-position" type="number" min="0" name="position_in_filters"
                   value="{{ old('position_in_filters', 0) }}"
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="property-step" class="mb-2 block text-[15px] font-medium text-[#231f20]">Шаг range</label>
                    <input id="property-step" type="number" min="0.0001" step="0.0001" name="step"
                           value="{{ old('step', 1) }}"
                           class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
                </div>
                <div>
                    <label for="property-digits" class="mb-2 block text-[15px] font-medium text-[#231f20]">Знаков после запятой</label>
                    <input id="property-digits" type="number" min="0" max="4" name="digits"
                           value="{{ old('digits', 0) }}"
                           class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
                </div>
            </div>

            <label for="property-excerpt" class="mb-2 block text-[15px] font-medium text-[#231f20]">Описание</label>
            <textarea id="property-excerpt" name="excerpt" rows="4"
                      class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">{{ old('excerpt') }}</textarea>

            <button type="submit"
                    class="rounded-[6px] bg-[#007eff] px-5 py-2 text-[15px] text-white transition-colors hover:bg-[#0064cc]">
                Создать
            </button>
            <a href="{{ route('admin.properties.index') }}"
               class="ml-3 text-[#007eff] transition-colors hover:text-[#0064cc]">Отмена</a>
        </form>
    </div>
@endsection
