
@extends('layouts.app')

@section('title', 'Product Details - ' . config('app.name'))

@section('content')
<div class="inventory-page product-details-page">

    <div class="page-heading">
        <div>
            <span class="page-eyebrow">PRODUCT CATALOG</span>
            <h2>Product Details</h2>
            <p>View complete product information.</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('products.index') }}" class="btn product-back-btn">
                ← Back
            </a>

            @can('permission', 'products.update')
                <a href="{{ route('products.edit', $product) }}" class="btn product-primary-btn">
                    Edit Product
                </a>
            @endcan
        </div>
    </div>

    <div class="product-detail-card">
        <div class="product-detail-header">
            <div class="product-detail-symbol">P</div>
            <div class="flex-grow-1">
                <h4>{{ $product->name }}</h4>
                <span class="product-code">{{ $product->sku }}</span>
            </div>

            @if ($product->is_active)
                <span class="product-status active">Active</span>
            @else
                <span class="product-status inactive">Inactive</span>
            @endif
        </div>

        <div class="product-detail-body">
            <div class="detail-section-title">General Information</div>

            <div class="row g-4">
                <div class="col-md-6 detail-item">
                    <span>Product Name</span>
                    <strong>{{ $product->name }}</strong>
                </div>

                <div class="col-md-6 detail-item">
                    <span>Slug</span>
                    <strong>{{ $product->slug ?: '—' }}</strong>
                </div>

                <div class="col-md-6 detail-item">
                    <span>SKU</span>
                    <strong>{{ $product->sku }}</strong>
                </div>

                <div class="col-md-6 detail-item">
                    <span>Barcode</span>
                    <strong>{{ $product->barcode ?: '—' }}</strong>
                </div>

                <div class="col-md-6 detail-item">
                    <span>Category</span>
                    <strong>{{ $product->category?->name ?? '—' }}</strong>
                </div>

                <div class="col-md-6 detail-item">
                    <span>Unit</span>
                    <strong>
                        {{ $product->unit?->name ?? '—' }}
                        @if ($product->unit?->short_name)
                            ({{ $product->unit->short_name }})
                        @endif
                    </strong>
                </div>

                <div class="col-12 detail-item">
                    <span>Description</span>
                    <strong class="detail-description">
                        {{ $product->description ?: 'No description provided.' }}
                    </strong>
                </div>
            </div>

            <div class="detail-section-title pricing-section-title">Pricing & Reorder Settings</div>

            <div class="row g-4">
                <div class="col-md-4 detail-item">
                    <span>Purchase Price</span>
                    <strong class="detail-price">
                        {{ number_format((float) $product->purchase_price, 2) }}
                    </strong>
                </div>

                <div class="col-md-4 detail-item">
                    <span>Selling Price</span>
                    <strong class="detail-price selling-price">
                        {{ number_format((float) $product->selling_price, 2) }}
                    </strong>
                </div>

                <div class="col-md-4 detail-item">
                    <span>Reorder Level</span>
                    <strong>{{ number_format((float) $product->reorder_level, 2) }}</strong>
                </div>
            </div>

            <div class="detail-section-title pricing-section-title">Record Information</div>

            <div class="row g-4">
                <div class="col-md-6 detail-item">
                    <span>Created At</span>
                    <strong>{{ $product->created_at?->format('M d, Y h:i A') ?? '—' }}</strong>
                </div>

                <div class="col-md-6 detail-item">
                    <span>Last Updated</span>
                    <strong>{{ $product->updated_at?->format('M d, Y h:i A') ?? '—' }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
