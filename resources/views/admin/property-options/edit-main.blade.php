@extends('admin.layouts.admin')

@section('header-title', 'Редактировать опцию свойства')

@section('content')
    <div class="mx-auto w-full max-w-[800px]">
        <h1 class="mb-5 text-[26px] font-semibold leading-none text-[#231f20]">Редактировать опцию свойства</h1>

        <form action="{{ route('admin.property-options.update', $option) }}" method="POST"
              class="rounded-[10px] border border-[#e5e5e5] bg-white p-6">
            @csrf
            @method('PUT')

            <label for="option-property" class="mb-2 block text-[15px] font-medium text-[#231f20]">Свойство</label>
            <select id="option-property" name="property_id" required
                    class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
                @foreach($properties as $property)
                    <option value="{{ $property->id }}" @selected((string) old('property_id', $option->property_id) === (string) $property->id)>
                        {{ $property->title }}
                    </option>
                @endforeach
            </select>

            <label for="option-value" class="mb-2 block text-[15px] font-medium text-[#231f20]">Значение</label>
            <input id="option-value" type="text" name="value" value="{{ old('value', $option->value) }}" required
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">

            <label for="option-slug" class="mb-2 block text-[15px] font-medium text-[#231f20]">Slug опции</label>
            <input id="option-slug" type="text" name="slug" value="{{ old('slug', $option->slug) }}" required
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
            @error('slug')
                <p class="mb-4 -mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <label for="option-numeric" class="mb-2 block text-[15px] font-medium text-[#231f20]">Числовое значение</label>
            <input id="option-numeric" type="number" step="0.01" name="numeric_value"
                   value="{{ old('numeric_value', $option->numeric_value) }}"
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">

            <label for="option-color" class="mb-2 block text-[15px] font-medium text-[#231f20]">HEX-цвет</label>
            <input id="option-color" type="text" name="color_hex" value="{{ old('color_hex', $option->color_hex) }}"
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">

            <label for="option-excerpt" class="mb-2 block text-[15px] font-medium text-[#231f20]">Описание</label>
            <textarea id="option-excerpt" name="excerpt" rows="4"
                      class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">{{ old('excerpt', $option->excerpt) }}</textarea>

            <div class="mb-5 flex items-center gap-4">
                <button type="submit"
                        class="rounded-[6px] bg-[#007eff] px-5 py-2 text-[15px] text-white transition-colors hover:bg-[#0064cc]">
                    Сохранить
                </button>
                <a href="{{ route('admin.property-options.index') }}"
                   class="text-[#007eff] transition-colors hover:text-[#0064cc]">Отмена</a>
            </div>
        </form>

        <div class="rounded-[10px] border border-[#e5e5e5] bg-white p-6">
            <h2 class="mb-4 text-[20px] font-semibold text-[#231f20]">Прикреплённые варианты</h2>
            @if($option->variants->isEmpty())
                <p class="text-[15px] text-[#6b6b6b]">Варианты пока не прикреплены.</p>
            @else
                <ul class="space-y-2 text-[15px]">
                    @foreach($option->variants as $variant)
                        <li>{{ $variant->title }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
