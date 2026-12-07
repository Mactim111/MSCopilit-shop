<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryAdminController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $visibleCategoryIds = null;
        $rootCategoryIds = [];

        if ($search !== '') {
            $allCategories = Category::query()
                ->get(['id', 'parent_id', 'title'])
                ->keyBy('id');
            $normalizedSearch = Str::lower($search);
            $matchingCategories = $allCategories->filter(
                fn (Category $category) => Str::contains(Str::lower($category->title), $normalizedSearch)
            );
            $visibleCategoryIds = [];

            foreach ($matchingCategories as $category) {
                $ancestor = $category;

                // Include ancestors so a matching nested category stays understandable in the table.
                while ($ancestor !== null && ! isset($visibleCategoryIds[$ancestor->id])) {
                    $visibleCategoryIds[$ancestor->id] = true;

                    if ($ancestor->parent_id === null) {
                        $rootCategoryIds[$ancestor->id] = true;
                        break;
                    }

                    $ancestor = $allCategories->get($ancestor->parent_id);
                }
            }
        }

        $categoryQuery = Category::query()
            ->whereNull('parent_id')
            ->with([
                'children' => fn ($query) => $query->orderBy('title')->orderBy('id'),
                'children.children' => fn ($query) => $query->orderBy('title')->orderBy('id'),
            ])
            ->orderBy('title')
            ->orderBy('id');

        if ($search !== '') {
            $categoryQuery->whereIn('id', array_keys($rootCategoryIds));
        }

        $categories = $categoryQuery->paginate(20)->withQueryString();

        // Paginate root groups so a page never separates a parent from its descendants.
        $categoryRows = $categories->getCollection()
            ->flatMap(fn (Category $category) => $this->flattenCategoryRows($category))
            ->when(
                $visibleCategoryIds !== null,
                fn ($rows) => $rows->filter(fn ($row) => isset($visibleCategoryIds[$row['category']->id]))
            )
            ->values();

        return view('admin.categories.index', [
            'categories' => $categories,
            'categoryRows' => $categoryRows,
            'search' => $search,
        ]);
    }

    private function flattenCategoryRows(Category $category, int $level = 0): array
    {
        $rows = [['category' => $category, 'level' => $level]];

        if ($level >= 2) {
            return $rows;
        }

        foreach ($category->children as $child) {
            array_push($rows, ...$this->flattenCategoryRows($child, $level + 1));
        }

        return $rows;
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['title' => 'required']);
        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Категория создана');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate(['title' => 'required']);
        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Категория обновлена');
    }

    public function destroy(Category $category)
    {
        if (
            $category->products()->withTrashed()->exists()
            || $category->pivotProducts()->withTrashed()->exists()
        ) {
            return back()->with('error', 'Нельзя удалить категорию, пока к ней привязаны товары.');
        }

        if ($category->children()->withTrashed()->exists()) {
            return back()->with('error', 'Сначала удалите или переместите дочерние категории.');
        }

        $category->delete();
        return back()->with('success', 'Категория удалена');
    }
}
