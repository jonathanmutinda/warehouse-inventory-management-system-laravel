
@extends('layouts.app')

@section('title', 'Stock Overview - ' . config('app.name'))

@section('content')
<div class="stock-overview-page">

    {{-- Page heading --}}
    <div class="stock-page-heading">
        <div>
            <span class="stock-eyebrow">INVENTORY MANAGEMENT</span>
            <h1>Stock Overview</h1>
            <p>Monitor stock levels, warehouse balances and product availability.</p>
        </div>

        <div class="stock-heading-actions">
            @can('permission', 'stock.view')
                <a href="{{ route('stock-movements.index') }}" class="stock-btn stock-btn-light">
                    <i class="bi bi-arrow-left-right"></i>
                    Movement Ledger
                </a>
            @endcan

            @can('permission', 'stock-adjustments.create')
                <a href="{{ route('stock-adjustments.create') }}" class="stock-btn stock-btn-primary">
                    <i class="bi bi-sliders"></i>
                    Stock Adjustment
                </a>
            @endcan
        </div>
    </div>

    {{-- Welcome banner --}}
    <div class="stock-overview-banner">
        <div class="stock-banner-content">
            <span class="stock-banner-label">STOCK CONTROL CENTRE</span>
            <h2>Stay in control of your inventory.</h2>
            <p>
                Get a clear view of quantities held across your warehouses,
                monitor reserved stock and identify available inventory.
            </p>
        </div>
        <div class="stock-banner-icon">
            <i class="bi bi-boxes"></i>
        </div>
    </div>

    {{-- Success message --}}
    @if (session('success'))
        <div class="alert alert-success stock-alert" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- Filters --}}
    <div class="stock-panel stock-filter-panel">
        <div class="stock-panel-heading">
            <div class="stock-panel-title">
                <span class="stock-panel-icon">
                    <i class="bi bi-funnel"></i>
                </span>
                <div>
                    <h3>Filter Stock</h3>
                    <p>Find stock records by warehouse or product.</p>
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('stock.index') }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="warehouse_id" class="form-label">Warehouse</label>
                    <select
                        name="warehouse_id"
                        id="warehouse_id"
                        class="form-select @error('warehouse_id') is-invalid @enderror"
                    >
                        <option value="">All Warehouses</option>
                        @foreach ($warehouses as $warehouse)
                            <option
                                value="{{ $warehouse->id }}"
                                @selected((string) ($filters['warehouse_id'] ?? '') === (string) $warehouse->id)
                            >
                                {{ $warehouse->name }} ({{ $warehouse->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('warehouse_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-5">
                    <label for="product_id" class="form-label">Product</label>
                    <select
                        name="product_id"
                        id="product_id"
                        class="form-select @error('product_id') is-invalid @enderror"
                    >
                        <option value="">All Products</option>
                        @foreach ($products as $product)
                            <option
                                value="{{ $product->id }}"
                                @selected((string) ($filters['product_id'] ?? '') === (string) $product->id)
                            >
                                {{ $product->name }} ({{ $product->sku }})
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="stock-btn stock-btn-primary w-100">
                        <i class="bi bi-search"></i>
                        Filter
                    </button>
                    <a href="{{ route('stock.index') }}" class="stock-btn stock-btn-reset">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Stock table --}}
    <div class="stock-panel stock-table-panel">
        <div class="stock-panel-heading stock-table-heading">
            <div class="stock-panel-title">
                <span class="stock-panel-icon stock-table-icon">
                    <i class="bi bi-box-seam"></i>
                </span>
                <div>
                    <h3>Warehouse Stock Balances</h3>
                    <p>Current quantities recorded for each warehouse and product.</p>
                </div>
            </div>

            <span class="stock-record-label">
                {{ $stocks->total() }} records
            </span>
        </div>

        <div class="table-responsive">
            <table class="table stock-modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>WAREHOUSE</th>
                        <th>PRODUCT</th>
                        <th>SKU</th>
                        <th>CATEGORY</th>
                        <th>UNIT</th>
                        <th class="text-end">QUANTITY</th>
                        <th class="text-end">RESERVED</th>
                        <th class="text-end">AVAILABLE</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($stocks as $stock)
                        @php
                            $availableQuantity = (float) $stock->quantity - (float) $stock->reserved_quantity;
                        @endphp

                        <tr>
                            <td>
                                <div class="stock-warehouse-name">
                                    {{ $stock->warehouse?->name ?? 'N/A' }}
                                </div>
                                <span class="stock-secondary-text">
                                    {{ $stock->warehouse?->code ?? 'N/A' }}
                                </span>
                            </td>

                            <td>
                                <span class="stock-product-name">
                                    {{ $stock->product?->name ?? 'N/A' }}
                                </span>
                            </td>

                            <td>
                                <span class="stock-sku">
                                    {{ $stock->product?->sku ?? 'N/A' }}
                                </span>
                            </td>

                            <td>
                                {{ $stock->product?->category?->name ?? 'N/A' }}
                            </td>

                            <td>
                                {{ $stock->product?->unit?->short_name ?? $stock->product?->unit?->name ?? 'N/A' }}
                            </td>

                            <td class="text-end stock-number">
                                {{ number_format((float) $stock->quantity, 4) }}
                            </td>

                            <td class="text-end stock-number stock-reserved">
                                {{ number_format((float) $stock->reserved_quantity, 4) }}
                            </td>

                            <td class="text-end">
                                <span class="stock-available">
                                    {{ number_format($availableQuantity, 4) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="stock-empty-state">
                                    <span class="stock-empty-icon">
                                        <i class="bi bi-inbox"></i>
                                    </span>
                                    <h4>No stock records found</h4>
                                    <p>There are no stock balances matching your current filters.</p>
                                    <a href="{{ route('stock.index') }}" class="stock-empty-link">
                                        Clear filters
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($stocks->hasPages())
            <div class="stock-pagination">
                {{ $stocks->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
