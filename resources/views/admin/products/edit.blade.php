@extends('admin.layouts.admin')

@section('header-title', 'Редактировать товар')

@section('content')
    @php
        $selectedSubcategory = $product->category;
        $selectedCategory = $selectedSubcategory?->parent;
        $selectedGroup = $selectedCategory?->parent;
    @endphp

    <div class="mx-auto w-full max-w-[800px]">
        <h1 class="mb-5 text-[26px] font-semibold leading-none text-[#231f20]">Редактировать товар</h1>

        <form action="{{ route('admin.products.update', $product) }}" method="POST"
              class="rounded-[10px] border border-[#e5e5e5] bg-white p-6">
            @csrf
            @method('PUT')

            <label for="product-title" class="mb-2 block text-[15px] font-medium text-[#231f20]">Название</label>
            <input id="product-title" type="text" name="title" value="{{ old('title', $product->title) }}" required
                   class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
            @error('title')
                <p class="mb-4 -mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <label for="product-group" class="mb-2 block text-[15px] font-medium text-[#231f20]">Группа категорий</label>
            <select id="product-group" data-product-group
                    class="mb-4 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
                <option value="">Выберите группу категорий</option>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}" @selected((string) old('group_id', $selectedGroup?->id) === (string) $group->id)>
                        {{ $group->title }}
                    </option>
                @endforeach
            </select>

            <div data-product-category-wrap>
                <label for="product-category" class="mb-2 block text-[15px] font-medium text-[#231f20]">Категория</label>
                <select id="product-category" data-product-category
                        class="mb-4 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
                    <option value="">Выберите категорию</option>
                </select>
            </div>

            <div data-product-subcategory-wrap>
                <label for="product-subcategory" class="mb-2 block text-[15px] font-medium text-[#231f20]">Подкатегория</label>
                <select id="product-subcategory" name="category_id" data-product-subcategory
                        class="mb-5 w-full rounded-[6px] border border-gray-300 px-4 py-2 text-[15px]">
                    <option value="">Выберите подкатегорию</option>
                </select>
            </div>
            @error('category_id')
                <p class="mb-4 -mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <button type="submit"
                    class="rounded-[6px] bg-[#007eff] px-5 py-2 text-[15px] text-white transition-colors hover:bg-[#0064cc]">
                Сохранить
            </button>
            <a href="{{ route('admin.products.index') }}"
               class="ml-3 text-[#007eff] transition-colors hover:text-[#0064cc]">
                Отмена
            </a>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @php
                $categoryOptions = $categories->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'parent_id' => $category->parent_id,
                        'title' => $category->title,
                    ];
                })->values();
                $subcategoryOptions = $subcategories->map(function ($subcategory) {
                    return [
                        'id' => $subcategory->id,
                        'parent_id' => $subcategory->parent_id,
                        'title' => $subcategory->title,
                    ];
                })->values();
            @endphp
            const categories = @json($categoryOptions);
            const subcategories = @json($subcategoryOptions);
            const groupSelect = document.querySelector('[data-product-group]');
            const categoryWrap = document.querySelector('[data-product-category-wrap]');
            const categorySelect = document.querySelector('[data-product-category]');
            const subcategoryWrap = document.querySelector('[data-product-subcategory-wrap]');
            const subcategorySelect = document.querySelector('[data-product-subcategory]');
            if (!groupSelect || !categoryWrap || !categorySelect || !subcategoryWrap || !subcategorySelect) return;

            const initialCategoryId = @json(old('category_id', $selectedSubcategory?->id));
            const initialCategory = subcategories.find(function (subcategory) {
                return String(subcategory.id) === String(initialCategoryId);
            });
            const initialCategoryParentId = initialCategory ? String(initialCategory.parent_id) : null;

            function fillSelect(select, items, placeholder, selectedId) {
                select.innerHTML = '';
                const placeholderOption = document.createElement('option');
                placeholderOption.value = '';
                placeholderOption.textContent = placeholder;
                select.appendChild(placeholderOption);
                items.forEach(function (item) {
                    const option = document.createElement('option');
                    option.value = String(item.id);
                    option.textContent = item.title;
                    option.selected = String(item.id) === String(selectedId);
                    select.appendChild(option);
                });
            }

            function loadCategories(selectedCategoryId) {
                const groupId = groupSelect.value;
                if (!groupId) {
                    categoryWrap.classList.add('hidden');
                    subcategoryWrap.classList.add('hidden');
                    return;
                }
                const availableCategories = categories.filter(function (category) {
                    return String(category.parent_id) === String(groupId);
                });
                fillSelect(categorySelect, availableCategories, 'Выберите категорию', selectedCategoryId);
                categoryWrap.classList.remove('hidden');
            }

            function loadSubcategories(selectedSubcategoryId) {
                const categoryId = categorySelect.value;
                if (!categoryId) {
                    subcategoryWrap.classList.add('hidden');
                    return;
                }
                const availableSubcategories = subcategories.filter(function (subcategory) {
                    return String(subcategory.parent_id) === String(categoryId);
                });
                fillSelect(subcategorySelect, availableSubcategories, 'Выберите подкатегорию', selectedSubcategoryId);
                subcategoryWrap.classList.remove('hidden');
                subcategorySelect.name = 'category_id';
            }

            loadCategories(@json($selectedCategory?->id));
            categorySelect.value = String(@json($selectedCategory?->id));
            loadSubcategories(initialCategoryId);

            groupSelect.addEventListener('change', function () {
                subcategoryWrap.classList.add('hidden');
                subcategorySelect.value = '';
                subcategorySelect.name = '';
                loadCategories('');
            });

            categorySelect.addEventListener('change', function () {
                subcategoryWrap.classList.add('hidden');
                subcategorySelect.value = '';
                subcategorySelect.name = '';
                loadSubcategories('');
            });
        });
    </script>
@endsection
