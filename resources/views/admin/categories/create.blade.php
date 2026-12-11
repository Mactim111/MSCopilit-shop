@extends('admin.layouts.admin')

@section('header-title', $pageTitle)

@section('content')
    <div class="mx-auto w-full max-w-[800px]">
        <h1 class="mb-2 text-[26px] font-semibold leading-none text-[#231f20]">{{ $pageTitle }}</h1>
        @if($parent)
            <p class="mb-5 text-[15px] text-gray-600">
                {{ $pageTitle }} для <span class="font-semibold text-[#231f20]">{{ $parent->title }}</span>
            </p>
        @else
            <div class="mb-5"></div>
        @endif

        <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data"
              class="rounded-[10px] border border-[#e5e5e5] bg-white p-6">
            @csrf
            @if($parent)
                <input type="hidden" name="parent_id" value="{{ old('parent_id', $parent->id) }}">
            @endif

            @error('parent_id')
                <p class="mb-4 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <label for="category-title" class="mb-2 block text-[15px] font-medium text-[#231f20]">Название</label>
            <input id="category-title" type="text" name="title" value="{{ old('title') }}" required
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
            @error('title')
                <p class="mb-4 -mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <label for="category-image"
                   class="mb-2 block text-[15px] font-medium text-[#231f20]">Изображение</label>

            <div data-category-image-empty>
                <div class="mb-5 flex items-center">
                    <label for="category-image"
                           class="cursor-pointer text-[16px] text-[#007eff] mr-[5px] transition-all duration-200 hover:text-[#0064cc]">
                        Добавить изображение
                    </label>
                    <span class="group relative inline-flex h-5 w-[25px] shrink-0 items-center justify-center pr-[10px]"
                          tabindex="0"
                          aria-label="Информация о допустимых файлах">
                        @include('products.icons.info-icon')
                        <span role="tooltip"
                              class="invisible absolute left-full top-1/2 z-30 w-[min(320px,calc(100vw-100px))] -translate-y-1/2 rounded-[10px] border-[1.25px] border-[#e5e5e5] bg-white py-[6px] pl-[6px] pr-[2px] text-left text-black opacity-0 shadow-[0_-2px_4px_#231f200d,0_4px_8px_#231f201a] transition-opacity group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                            <span class="absolute -left-[5px] top-1/2 h-2 w-2 -translate-y-1/2 rotate-45 border-b border-l border-[#e5e5e5] bg-white"></span>
                            <span class="relative block rounded-[7px] px-[9px] py-[5px]">
                                <ul class="list-disc space-y-1 pl-5 text-[14px] leading-snug">
                                    <li>Изображение в форматах JPG или PNG, размером до 5 МБ.</li>
                                    <li>Разрешение изображения должно составлять 220х141 пикселей.</li>
                                </ul>
                            </span>
                        </span>
                    </span>
                </div>
            </div>

            <input id="category-image"
                   type="file"
                   name="image"
                   accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                   class="sr-only"
                   data-category-image-input>

            @error('image')
                <p class="mb-4 -mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <div class="relative mb-5 hidden h-[141px] w-[220px]"
                 data-category-image-preview>
                <img src="" alt="Предварительный просмотр изображения"
                     class="h-[141px] w-[220px] rounded-[6px] object-cover"
                     data-category-image-preview-img>
                <button type="button"
                        aria-label="Удалить предварительно загруженное изображение"
                        class="absolute -bottom-3 -right-3 z-10 flex h-7 w-7 cursor-pointer items-center justify-center rounded-full bg-white shadow-[0_2px_5px_#231f2033]"
                        data-category-image-preview-remove>
                    <svg class="h-7 w-7" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                        <circle cx="14" cy="14" r="14" fill="#DC092E"/>
                        <path d="M8.5 14h11" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>

            <p class="mb-5 text-sm text-gray-600">
                После создания сущность останется черновиком, пока вы не активируете её.
            </p>

            <button type="submit"
                    class="rounded-[6px] bg-[#007eff] px-5 py-2 text-[15px] text-white transition-colors hover:bg-[#0064cc]">
                Создать
            </button>
            <a href="{{ route('admin.categories.index') }}"
               class="ml-3 text-[#007eff] transition-colors hover:text-[#0064cc]">
                Отмена
            </a>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.querySelector('[data-category-image-input]');
            const emptyState = document.querySelector('[data-category-image-empty]');
            const preview = document.querySelector('[data-category-image-preview]');
            const previewImage = document.querySelector('[data-category-image-preview-img]');
            const removePreview = document.querySelector('[data-category-image-preview-remove]');

            if (!input || !emptyState || !preview || !previewImage || !removePreview) return;

            let previewUrl = null;

            input.addEventListener('change', function () {
                const file = input.files && input.files[0];
                if (!file) return;

                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = URL.createObjectURL(file);
                previewImage.src = previewUrl;
                emptyState.classList.add('hidden');
                preview.classList.remove('hidden');
            });

            removePreview.addEventListener('click', function () {
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }
                input.value = '';
                previewImage.removeAttribute('src');
                preview.classList.add('hidden');
                emptyState.classList.remove('hidden');
            });
        });
    </script>
@endsection
