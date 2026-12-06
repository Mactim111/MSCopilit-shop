<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductAdminController extends Controller
{

    public function index(Request $request)
    {
        $query = Product::withTrashed()->with(['category', 'brand']);


        // Поиск
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Фильтр по категории
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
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
            'categories' => Category::all(),
            'sort'       => $sort,
            'dir'        => $dir,
        ]);
    }


    public function create()
    {
        return view('admin.products.create', [
            'categories' => $this->selectableSubcategories(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required',
            'description' => 'nullable',
            'category_id' => $this->categorySelectionRules(),
            'brand_id' => 'nullable|exists:categories,id',
        ]);

        // Создаём товар
        $slugBase = Str::slug($data['title']);
        $slug = $slugBase . '-' . rand(10000, 99999);

        $data['slug'] = $slug;
        $product = Product::create($data);


        return redirect()->route('admin.products.index')->with('success', 'Товар создан');
    }

    public function edit(Product $product)
    {
        return view('admin.products.edit', [
            'product'    => $product,
            'categories' => $this->selectableSubcategories(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'title'       => 'required',
            'description' => 'nullable',
            'category_id' => $this->categorySelectionRules(),
            'brand_id' => 'nullable|exists:categories,id',
        ]);

        if ($data['title'] !== $product->title) {
            $slugBase = Str::slug($data['title']);
            $slug = $slugBase . '-' . rand(10000, 99999);
            $data['slug'] = $slug;
        }

        $product->update($data);


        return redirect()->route('admin.products.edit', $product)->with('success', 'Товар обновлён');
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

                // Товары назначаются только активной конечной подкатегории третьего уровня.
                $isSubcategory = $category
                    && $category->parent_id !== null
                    && $category->parent
                    && $category->parent->parent_id !== null
                    && $category->parent->parent
                    && $category->parent->parent->parent_id === null
                    && ! $category->children()->withTrashed()->exists();

                if (! $isSubcategory) {
                    $fail('Выберите активную подкатегорию третьего уровня.');
                }
            },
        ];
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

        return response()->json(['status' => 'deleted']);
    }

    public function restore($slug)
    {
        $product = Product::withTrashed()
            ->where('slug', $slug)
            ->firstOrFail();
        $product->restore();
        return response()->json(['status' => 'restored']);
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