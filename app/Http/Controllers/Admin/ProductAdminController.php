<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ProductAdminController extends Controller
{

    public function index(Request $request)
    {
        $query = Product::withTrashed()->with(['category', 'brand']);


        // Поиск
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Фильтр по конечной подкатегории
        if ($request->filled('subcategory')) {
            $query->where('category_id', $request->subcategory);
        }

        // Фильтр по наличию
        // if ($request->filled('stock')) {
        //     if ($request->stock === 'in') {
        //         $query->where('stock', '>', 0);
        //     } elseif ($request->stock === 'out') {
        //         $query->where('stock', '=', 0);
        //     }
        // }

        // Фильтр по цене
        // if ($request->filled('price_min')) {
        //     $query->where('price', '>=', $request->price_min);
        // }
        // if ($request->filled('price_max')) {
        //     $query->where('price', '<=', $request->price_max);
        // }

        // Сортировка
        $sort = $request->get('sort', 'id');
        $dir  = $request->get('dir', 'asc');

        $query->orderBy($sort, $dir);

        return view('admin.products.index', [
            'products'   => $query->paginate(20)->withQueryString(),
            'subcategories' => $this->selectableSubcategories(),
            'search' => $request->search,
            'sort'       => $sort,
            'dir'        => $dir,
        ]);
    }


    public function create()
    {
        return view('admin.products.create', [
            'groups' => Category::query()->whereNull('parent_id')->orderBy('title')->get(),
            'categories' => Category::query()
                ->whereNotNull('parent_id')
                ->whereHas('parent', fn ($query) => $query->whereNull('parent_id'))
                ->orderBy('title')
                ->get(),
            'subcategories' => $this->selectableSubcategories(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'category_id' => $this->categorySelectionRules(),
            'brand_id' => 'nullable|exists:brands,id',
        ]);

        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['is_active'] = false;
        $product = Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Товар создан как черновик.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.edit', [
            'product'    => $product,
            'groups' => Category::query()->whereNull('parent_id')->orderBy('title')->get(),
            'categories' => Category::query()
                ->whereNotNull('parent_id')
                ->whereHas('parent', fn ($query) => $query->whereNull('parent_id'))
                ->orderBy('title')
                ->get(),
            'subcategories' => $this->selectableSubcategories(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'category_id' => $this->categorySelectionRules(),
            'brand_id' => 'nullable|exists:brands,id',
        ]);

        if ($data['title'] !== $product->title) {
            $data['slug'] = $this->uniqueSlug($data['title'], $product->id);
        }

        $product->update($data);

        return redirect()
            ->route('admin.products.edit', $product->fresh())
            ->with('success', 'Изменения сохранены');
    }

    private function selectableSubcategories(): \Illuminate\Database\Eloquent\Collection
    {
        return Category::query()
            ->whereHas('parent.parent', fn ($query) => $query->whereNull('parent_id'))
            ->whereDoesntHave('children', fn ($query) => $query->withTrashed())
            ->with('parent.parent')
            ->orderBy('title')
            ->get();
    }

    private function categorySelectionRules(): array
    {
        return [
            'required',
            'integer',
            Rule::exists('categories', 'id')->whereNull('deleted_at'),
            function (string $attribute, mixed $value, \Closure $fail): void {
                $category = Category::query()->with('parent')->find($value);

                // Товары назначаются только конечной подкатегории третьего уровня.
                $isSubcategory = $category
                    && $category->parent_id !== null
                    && $category->parent
                    && $category->parent->parent_id !== null
                    && $category->parent->parent
                    && $category->parent->parent->parent_id === null
                    && ! $category->children()->withTrashed()->exists();

                if (! $isSubcategory) {
                    $fail('Выберите подкатегорию третьего уровня.');
                }
            },
        ];
    }

    private function uniqueSlug(string $title, ?int $exceptId = null): string
    {
        $baseSlug = Str::slug($title) ?: 'product';
        $slug = $baseSlug;
        $suffix = 2;

        while (Product::withTrashed()
            ->where('slug', $slug)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists()) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        return $slug;
    }

    public function toggleActive(Product $product)
    {
        return DB::transaction(function () use ($product) {
            $product = Product::query()->withTrashed()->lockForUpdate()->findOrFail($product->id);

            if ($product->is_active) {
                $product->update(['is_active' => false]);

                return back()->with('success', 'Товар и все его варианты скрыты.');
            }

            $hasReadyVariant = $product->variants()
                ->withTrashed()
                ->where('is_active', true)
                ->exists();

            if (! $hasReadyVariant) {
                return back()->with(
                    'error',
                    "Товар «{$product->title}» нельзя активировать: у него нет активного варианта."
                );
            }

            $product->update(['is_active' => true]);

            return back()->with('success', 'Товар и готовые варианты активированы.');
        });
    }

    // public function destroy(Product $product)
    // {
    //     // if ($product->image) {
        //     Storage::disk('public')->delete($product->image);
        // }
    //     $product->delete();
    //     return back()->with('success', 'Товар удалён');
    // }

    public function destroy(Product $product)
    {
        $product->delete();

        return back()->with('success', 'Товар удалён.');
    }

    public function restore($slug)
    {
        $product = Product::withTrashed()
            ->where('slug', $slug)
            ->firstOrFail();
        $product->restore();
        return back()->with('success', 'Товар восстановлен.');
    }

//    public function deleteImage(ProductImage $image)
//    {
//        Storage::disk('public')->delete($image->path);
//        $image->delete();
//
//        return back()->with('success', 'Изображение удалено');
//    }

    public function forceDelete($slug)
    {
        $product = Product::withTrashed()
            ->where('slug', $slug)
            ->firstOrFail();

        // Удаляем товар окончательно
        $product->forceDelete();

        return response()->json(['status' => 'forceDeleted']);
    }

}