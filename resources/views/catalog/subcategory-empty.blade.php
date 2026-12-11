@extends('layouts.main')

@section('content')
    <div class="max-w-[1500px] py-[24px] mx-auto flex items-center text-[13px] text-[#7b7979]">
        <x-breadcrumbs :items="[
            ['title' => 'Главная', 'url' => route('home')],
            ['title' => 'Каталог', 'url' => route('catalog.index')],
            ['title' => $group->title, 'url' => route('catalog.group', $group->slug)],
            ['title' => $category->title, 'url' => route('catalog.category', [$group->slug, $category->slug])],
            ['title' => $subcategory->title],
        ]" />
    </div>

    <main class="mx-auto max-w-[1500px] py-8">
        <h1 class="mb-4 text-[34px] font-bold text-[#231F20]">{{ $subcategory->title }}</h1>
        <p class="text-[16px] text-[#6b6b6b]">Товаров пока нет.</p>
    </main>
@endsection
