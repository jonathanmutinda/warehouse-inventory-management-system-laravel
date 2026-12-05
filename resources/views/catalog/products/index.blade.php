
@extends('layouts.app')

@section('title', 'Products - ' . config('app.name'))

@section('content')
<div class="inventory-page products-page">

    <div class="page-heading">
        <div>
            <span class="page-eyebrow">PRODUCT CATALOG</span>
            <h2>Products</h2>
            <p>Manage your product records, pricing and stock settings.</p>
        </div>

        @can('permission', 'products.create')
            <a href="{{ route('products.create') }}" class="btn product-primary-btn">
                <span class="me-2">+</span> Add Product
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3">
            {{ session('success') }}
        </div>
    @endif

    @php
    $totalProducts = $products->total();
    $activeProducts = \App\Models\Product::where('is_active', true)->count();
    $inactiveProducts = \App\Models\Product::where('is_active', false)->count();
@endphp

<div class="product-summary-grid">

    <div class="product-summary-card total-card">
        <div class="summary-card-icon">P</div>
        <div>
            <span>Total Products</span>
            <h3>{{ $totalProducts }}</h3>
            <small>All registered products</small>
        </div>
    </div>

    <div class="product-summary-card active-card">
        <div class="summary-card-icon">✓</div>
        <div>
            <span>Active Products</span>
            <h3>{{ $activeProducts }}</h3>
            <small>Currently active products</small>
        </div>
    </div>

    <div class="product-summary-card inactive-card">
        <div class="summary-card-icon">!</div>
        <div>
            <span>Inactive Products</span>
            <h3>{{ $inactiveProducts }}</h3>
            <small>Currently inactive products</small>
        </div>
    </div>

</div>

    <div class="product-table-card">
        <div class="product-table-heading">
            <div>
                <h5>Product Directory</h5>
                <p>All registered products in your inventory</p>
            </div>
            <div class="product-count">
                {{ $products->total() }} Products
            </div>
        </div>

        <div class="table-responsive">
            <table class="table product-modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Barcode</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Purchase Price</th>
                        <th>Selling Price</th>
                        <th>Reorder Level</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td class="text-muted">
                                {{ $products->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <div class="product-name-cell">
                                    <span class="product-icon">P</span>
                                    <span class="fw-semibold">{{ $product->name }}</span>
                                </div>
                            </td>

                            <td>
                                <span class="product-code">{{ $product->sku }}</span>
                            </td>

                            <td>{{ $product->barcode ?: '—' }}</td>

                            <td>
                                <span class="product-category">
                                    {{ $product->category?->name ?? '—' }}
                                </span>
                            </td>

                            <td>{{ $product->unit?->short_name ?? $product->unit?->name ?? '—' }}</td>

                            <td class="price-cell">
                                {{ number_format((float) $product->purchase_price, 2) }}
                            </td>

                            <td class="price-cell selling-price">
                                {{ number_format((float) $product->selling_price, 2) }}
                            </td>

                            <td>{{ number_format((float) $product->reorder_level, 2) }}</td>

                            <td>
                                @if ($product->is_active)
                                    <span class="product-status active">Active</span>
                                @else
                                    <span class="product-status inactive">Inactive</span>
                                @endif
                            </td>

                            <td>
                                <div class="product-actions">
                                    @can('permission', 'products.view')
                                        <a href="{{ route('products.show', $product) }}"
                                           class="product-action-btn view" title="View product">
                                            View
                                        </a>
                                    @endcan

                                    @can('permission', 'products.update')
                                        <a href="{{ route('products.edit', $product) }}"
                                           class="product-action-btn edit" title="Edit product">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('permission', 'products.delete')
                                        <form method="POST"
                                              action="{{ route('products.destroy', $product) }}"
                                              onsubmit="return confirm('Delete this product?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="product-action-btn delete">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="product-empty">
                                <div class="empty-product-icon">P</div>
                                <h6>No products found</h6>
                                <p>Products you add will appear here.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="product-pagination">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
