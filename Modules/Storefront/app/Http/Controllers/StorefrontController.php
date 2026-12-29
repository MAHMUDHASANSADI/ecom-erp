<?php

namespace Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Catalog\Repositories\Contracts\ProductRepositoryInterface;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CategoryRepositoryInterface $categories
    ) {}

    /**
     * Public product listing with optional category filter and search.
     */
    public function index(Request $request): View
    {
        $category = $request->filled('category_id')
            ? Category::active()->findOrFail($request->integer('category_id'))
            : null;

        return $this->catalog($request, $category);
    }

    /**
     * Filter by category slug (e.g. /shop/electronics).
     */
    public function byCategory(Request $request, string $slug): View
    {
        $category = $this->categories->findBySlug($slug);
        abort_if(! $category || ! $category->is_active, 404);

        return $this->catalog($request, $category);
    }

    private function catalog(Request $request, ?Category $selectedCategory): View
    {
        $filters = [
            'is_active' => true,
            'search' => $request->string('search')->trim()->value(),
            'sort' => $request->string('sort')->value(),
        ];

        if ($selectedCategory) {
            $filters['category_ids'] = [$selectedCategory->id, ...$selectedCategory->children()->active()->pluck('id')->all()];
        }

        $productList = $this->products->paginate($filters, 12)->withQueryString();
        $productList->getCollection()->loadSum('stockMovements', 'quantity_change');
        $topCategories = Category::active()->topLevel()
            ->with(['children' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->get();

        return view('storefront::shop.index', compact('productList', 'topCategories', 'selectedCategory', 'filters'));
    }

    /**
     * Public product detail page.
     */
    public function show(Product $product): View
    {
        abort_if(! $product->is_active, 404);
        $product->load('category');

        $related = Product::active()->with('category')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->withSum('stockMovements', 'quantity_change')
            ->limit(4)
            ->get();

        return view('storefront::shop.show', compact('product', 'related'));
    }
}
