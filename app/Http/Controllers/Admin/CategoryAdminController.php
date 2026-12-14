<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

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

    public function create(Request $request)
    {
        $parentId = $request->query('parent_id');
        $parent = null;

        if ($parentId !== null) {
            abort_unless(ctype_digit((string) $parentId), 404);
            $parent = Category::query()->findOrFail((int) $parentId);
            abort_if($this->categoryLevel($parent) >= 2, 404);
        }

        $level = $parent ? $this->categoryLevel($parent) + 1 : 0;
        $pageTitle = match ($level) {
            0 => 'Создать группу категорий',
            1 => 'Создать категорию',
            default => 'Создать подкатегорию',
        };

        return view('admin.categories.create', compact('parent', 'pageTitle', 'level'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'max:5120',
                'dimensions:width=220,height=141',
            ],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null) {
                        return;
                    }

                    $parent = Category::query()->find($value);

                    if (!$parent || $this->categoryLevel($parent) >= 2) {
                        $fail('Выберите группу или категорию, к которой можно добавить дочернюю сущность.');
                    }
                },
            ],
        ]);

        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['is_active'] = false;
        unset($data['image']);
        $category = Category::create($data);

        if ($request->hasFile('image')) {
            $category->update(['image' => $this->storeCategoryImage($request->file('image'), $category->slug)]);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Сущность категории создана как черновик.');
    }

    private function categoryLevel(Category $category): int
    {
        $level = 0;
        $parent = $category->parent;

        while ($parent !== null) {
            $level++;
            $parent = $parent->parent;
        }

        return $level;
    }

    private function uniqueSlug(string $title): string
    {
        $baseSlug = Str::slug($title) ?: 'category';
        $slug = $baseSlug;
        $suffix = 2;

        while (Category::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        return $slug;
    }

    private function storeCategoryImage(\Illuminate\Http\UploadedFile $image, string $slug): string
    {
        $directory = 'images/category-images/' . $slug;

        $extension = strtolower($image->getClientOriginalExtension());
        $path = $image->storeAs($directory, $slug . '.' . $extension, 'public');

        return 'storage/' . $path;
    }

    private function deleteCategoryImage(string $imagePath): void
    {
        $diskPath = Str::startsWith($imagePath, 'storage/')
            ? substr($imagePath, strlen('storage/'))
            : $imagePath;

        Storage::disk('public')->delete($diskPath);
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'max:5120',
                'dimensions:width=220,height=141',
            ],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $removeImage = $request->boolean('remove_image');

        unset($data['remove_image']);
        unset($data['image']);

        $updates = ['title' => $data['title']];

        if ($request->hasFile('image')) {
            $oldImage = $category->image;
            $newImage = $this->storeCategoryImage($request->file('image'), $category->slug);

            $updates['image'] = $newImage;
            $category->update($updates);

            if ($oldImage && $oldImage !== $newImage) {
                $this->deleteCategoryImage($oldImage);
            }
        } elseif ($removeImage) {
            if ($category->image) {
                $this->deleteCategoryImage($category->image);
            }
            $updates['image'] = null;
            $category->update($updates);
        } else {
            $category->update($updates);
        }

        return redirect()->back()->with('success', 'Изменения сохранены');
    }

    public function toggleActive(Category $category)
    {
        return DB::transaction(function () use ($category) {
            $category = Category::query()
                ->lockForUpdate()
                ->findOrFail($category->id);
            $level = $this->categoryLevel($category);

            if ($category->is_active) {
                $this->deactivateBranch($category, $level);

                return back()->with('success', $this->deactivationMessage($category, $level));
            }

            $readySubcategories = $this->readySubcategories($category, $level);

            if ($readySubcategories->isEmpty()) {
                return back()->with('error', $this->activationBlockedMessage($category, $level));
            }

            if ($level < 2) {
                $allSubcategoryIds = $this->subcategoriesQuery($category, $level)->pluck('id');
                $readySubcategoryIds = $readySubcategories->pluck('id');
                $unreadySubcategoryIds = $allSubcategoryIds->diff($readySubcategoryIds);

                if ($unreadySubcategoryIds->isNotEmpty()) {
                    Category::query()
                        ->whereIn('id', $unreadySubcategoryIds)
                        ->update(['is_active' => false]);
                }

                Category::query()
                    ->whereIn('id', $readySubcategoryIds)
                    ->update(['is_active' => true]);

                if ($level === 0) {
                    $allCategoryIds = $category->children()->pluck('id');
                    $readyCategoryIds = $readySubcategories->pluck('parent_id')->unique();
                    $unreadyCategoryIds = $allCategoryIds->diff($readyCategoryIds);

                    if ($unreadyCategoryIds->isNotEmpty()) {
                        Category::query()
                            ->whereIn('id', $unreadyCategoryIds)
                            ->update(['is_active' => false]);
                    }
                }

                Category::query()
                    ->whereIn('id', $readySubcategories->pluck('parent_id')->unique())
                    ->update(['is_active' => true]);
            }

            Category::query()
                ->whereKey($category->id)
                ->update(['is_active' => true]);
            $category->is_active = true;
            $this->activateAncestors($category);

            return back()->with('success', $this->activationMessage($category, $level, $readySubcategories->count()));
        });
    }

    private function subcategoriesQuery(Category $category, int $level): Builder
    {
        $query = Category::query();

        if ($level === 2) {
            return $query->whereKey($category->id);
        }

        if ($level === 1) {
            return $query->where('parent_id', $category->id);
        }

        return $query->whereIn(
            'parent_id',
            Category::query()->select('id')->where('parent_id', $category->id)
        );
    }

    private function readySubcategories(Category $category, int $level): Collection
    {
        return $this->subcategoriesQuery($category, $level)
            ->whereHas('products', fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('variants', fn ($variantQuery) => $variantQuery->where('is_active', true))
            )
            ->lockForUpdate()
            ->get(['id', 'parent_id']);
    }

    private function activateAncestors(Category $category): void
    {
        $ancestor = $category->parent;

        while ($ancestor !== null) {
            $ancestor->is_active = true;
            $ancestor->save();
            $ancestor = $ancestor->parent;
        }
    }

    private function deactivateBranch(Category $category, int $level): void
    {
        if ($level < 2) {
            $childIds = $category->children()->pluck('id');

            if ($childIds->isNotEmpty()) {
                Category::query()
                    ->whereIn('id', $childIds)
                    ->update(['is_active' => false]);

                if ($level === 0) {
                    Category::query()
                        ->whereIn('parent_id', $childIds)
                        ->update(['is_active' => false]);
                }
            }
        }

        $category->is_active = false;
        $category->save();

        $ancestor = $category->parent;

        while ($ancestor !== null) {
            $ancestor->is_active = $ancestor->children()
                ->where('is_active', true)
                ->exists();
            $ancestor->save();
            $ancestor = $ancestor->parent;
        }
    }

    private function activationBlockedMessage(Category $category, int $level): string
    {
        if ($level === 2) {
            return "Подкатегорию «{$category->title}» нельзя активировать: нет активного товара с активным вариантом.";
        }

        $entity = $level === 0 ? 'Группа категорий' : 'Категория';

        return "{$entity} «{$category->title}» не содержит подкатегорий с активными товарами и активными вариантами.";
    }

    private function activationMessage(Category $category, int $level, int $readyCount): string
    {
        if ($level === 2) {
            return "Подкатегория «{$category->title}» и её родительская цепочка активированы.";
        }

        $entity = $level === 0 ? 'Группа категорий' : 'Категория';

        return "{$entity} «{$category->title}» активирована. Опубликовано готовых подкатегорий: {$readyCount}.";
    }

    private function deactivationMessage(Category $category, int $level): string
    {
        return match ($level) {
            0 => "Группа категорий «{$category->title}» и все её дочерние сущности скрыты.",
            1 => "Категория «{$category->title}» и её подкатегории скрыты.",
            default => "Подкатегория «{$category->title}» скрыта.",
        };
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
