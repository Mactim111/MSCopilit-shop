@extends('admin.layouts.admin')

@section('header-title', 'Редактировать опцию свойства')

@section('content')
    <div class="mx-auto w-full max-w-[800px]">
        <h1 class="mb-2 text-[26px] font-semibold leading-none text-[#231f20]">Редактировать опцию свойства</h1>
        <p class="mb-5 text-[15px] text-[#6b6b6b]">Свойство: <span class="font-semibold text-[#231f20]">{{ $property->title }}</span></p>

        <form action="{{ route('admin.properties.options.update', [$property, $option]) }}" method="POST"
              class="rounded-[10px] border border-[#e5e5e5] bg-white p-6">
            @csrf
            @method('PUT')

            <label for="option-value" class="mb-2 block text-[15px] font-medium text-[#231f20]">Значение</label>
            <input id="option-value" type="text" name="value" value="{{ old('value', $option->value) }}" required
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">

            <label for="option-slug" class="mb-2 block text-[15px] font-medium text-[#231f20]">Slug опции</label>
            <input id="option-slug" type="text" name="slug" value="{{ old('slug', $option->slug) }}" required
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
            @error('slug')
                <p class="mb-4 -mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror

            @if($property->type === 'range')
                <label for="option-numeric" class="mb-2 block text-[15px] font-medium text-[#231f20]">Числовое значение</label>
                <input id="option-numeric" type="number" step="0.01" name="numeric_value"
                       value="{{ old('numeric_value', $option->numeric_value) }}"
                       class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
            @endif

            <label for="option-color" class="mb-2 block text-[15px] font-medium text-[#231f20]">HEX-цвет</label>
            <input id="option-color" type="text" name="color_hex" value="{{ old('color_hex', $option->color_hex) }}"
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">

            <label for="option-excerpt" class="mb-2 block text-[15px] font-medium text-[#231f20]">Описание</label>
            <textarea id="option-excerpt" name="excerpt" rows="4"
                      class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">{{ old('excerpt', $option->excerpt) }}</textarea>

            <button type="submit"
                    class="rounded-[6px] bg-[#007eff] px-5 py-2 text-[15px] text-white transition-colors hover:bg-[#0064cc]">
                Сохранить
            </button>
            <a href="{{ route('admin.properties.edit', $property) }}"
               class="ml-3 text-[#007eff] transition-colors hover:text-[#0064cc]">Отмена</a>
        </form>
    </div>
@endsection
