<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\Catalog\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $products,
    ) {
    }

    public function index(): View
    {
        return view('catalog.products.index', [
            'products' => $this->products->list()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('catalog.products.create', [
            'categories' => Category::active()->orderBy('name')->get(),
            'units' => Unit::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->products->create($request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'unit']);

        return view('catalog.products.show', [
            'product' => $product,
        ]);
    }

    public function edit(Product $product): View
    {
        return view('catalog.products.edit', [
            'product' => $product,
            'categories' => Category::active()->orderBy('name')->get(),
            'units' => Unit::active()->orderBy('name')->get(),
        ]);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product
    ): RedirectResponse {
        $this->products->update($product, $request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->products->delete($product);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product deleted successfully.');
    }
}
