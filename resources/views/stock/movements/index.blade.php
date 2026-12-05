
@extends('layouts.app')

@section('title', 'Stock Movement Ledger - ' . config('app.name'))

@section('content')
<div class="stock-module-page stock-movements-page">

    {{-- Page heading --}}
    <div class="stock-movement-heading">
        <div>
            <span class="stock-movement-eyebrow">INVENTORY MANAGEMENT</span>
            <h1>Stock Movement Ledger</h1>
            <p>Track and review historical stock movements across your warehouses and products.</p>
        </div>

        <a href="{{ route('stock.index') }}" class="stock-movement-back">
            <i class="bi bi-arrow-left"></i>
            Back to Stock Overview
        </a>
    </div>

    {{-- Banner --}}
    <div class="stock-movement-banner">
        <div class="stock-movement-banner-content">
            <span>STOCK ACTIVITY &amp; HISTORY</span>
            <h2>Every stock movement, clearly recorded.</h2>
            <p>
                Review quantity changes, warehouse activity and the users
                responsible for recording stock transactions.
            </p>
        </div>
        <div class="stock-movement-banner-icon">
            <i class="bi bi-arrow-left-right"></i>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card stock-movement-filter-card">
        <div class="card-body">
            <div class="stock-movement-section-heading">
                <div class="stock-movement-section-icon">
                    <i class="bi bi-funnel"></i>
                </div>
                <div>
                    <h3>Filter Movements</h3>
                    <p>Refine the ledger by warehouse, product, movement type or date.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('stock-movements.index') }}">
                <div class="row g-3">

                    <div class="col-lg-4 col-md-6">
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

                    <div class="col-lg-4 col-md-6">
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

                    <div class="col-lg-4 col-md-6">
                        <label for="movement_type" class="form-label">Movement Type</label>
                        <select
                            name="movement_type"
                            id="movement_type"
                            class="form-select @error('movement_type') is-invalid @enderror"
                        >
                            <option value="">All Movement Types</option>
                            @foreach ($movementTypes as $value => $label)
                                <option
                                    value="{{ $value }}"
                                    @selected(($filters['movement_type'] ?? '') === $value)
                                >
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('movement_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label for="date_from" class="form-label">Date From</label>
                        <input
                            type="date"
                            name="date_from"
                            id="date_from"
                            value="{{ $filters['date_from'] ?? '' }}"
                            class="form-control @error('date_from') is-invalid @enderror"
                        >
                        @error('date_from')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label for="date_to" class="form-label">Date To</label>
                        <input
                            type="date"
                            name="date_to"
                            id="date_to"
                            value="{{ $filters['date_to'] ?? '' }}"
                            class="form-control @error('date_to') is-invalid @enderror"
                        >
                        @error('date_to')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-lg-6 d-flex align-items-end gap-2">
                        <button type="submit" class="btn stock-movement-filter-btn">
                            <i class="bi bi-search me-1"></i>
                            Apply Filters
                        </button>

                        <a
                            href="{{ route('stock-movements.index') }}"
                            class="btn stock-movement-reset-btn"
                        >
                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Reset
                        </a>
                    </div>

                </div>
            </form>
        </div>
    </div>

    {{-- Movement ledger --}}
    <div class="card stock-movement-table-card">
        <div class="stock-movement-table-header">
            <div class="stock-movement-section-heading mb-0">
                <div class="stock-movement-section-icon stock-movement-ledger-icon">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <h3>Movement History</h3>
                    <p>Recorded stock transactions and resulting balances.</p>
                </div>
            </div>

            <span class="stock-movement-record-label">
                <i class="bi bi-list-ul me-1"></i>
                {{ $movements->total() }} records
            </span>
        </div>

        <div class="table-responsive">
            <table class="table stock-movement-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Warehouse</th>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Movement Type</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Balance After</th>
                        <th>Created By</th>
                        <th>Remarks</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td>
                                <div class="stock-movement-date">
                                    {{ $movement->created_at?->format('d M Y') ?? 'N/A' }}
                                </div>
                                <span class="stock-movement-time">
                                    {{ $movement->created_at?->format('H:i') ?? '' }}
                                </span>
                            </td>

                            <td>
                                <div class="stock-movement-warehouse">
                                    {{ $movement->warehouse?->name ?? 'N/A' }}
                                </div>
                                <span class="stock-movement-subtext">
                                    {{ $movement->warehouse?->code ?? 'N/A' }}
                                </span>
                            </td>

                            <td>
                                <span class="stock-movement-product">
                                    {{ $movement->product?->name ?? 'N/A' }}
                                </span>
                            </td>

                            <td>
                                <code class="stock-movement-sku">
                                    {{ $movement->product?->sku ?? 'N/A' }}
                                </code>
                            </td>

                            <td>
                                <span class="stock-movement-type">
                                    {{ $movementTypes[$movement->movement_type] ?? str_replace('_', ' ', ucfirst($movement->movement_type)) }}
                                </span>
                            </td>

                            <td class="text-end stock-movement-number">
                                {{ number_format((float) $movement->quantity, 4) }}
                            </td>

                            <td class="text-end">
                                <span class="stock-movement-balance">
                                    {{ number_format((float) $movement->balance_after, 4) }}
                                </span>
                            </td>

                            <td>
                                <div class="stock-movement-creator">
                                    <i class="bi bi-person-circle"></i>
                                    {{ $movement->creator?->name ?? 'System' }}
                                </div>
                            </td>

                            <td>
                                <span class="stock-movement-remarks">
                                    {{ $movement->remarks ?: 'N/A' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="stock-movement-empty">
                                    <div class="stock-movement-empty-icon">
                                        <i class="bi bi-arrow-left-right"></i>
                                    </div>
                                    <h4>No stock movements found</h4>
                                    <p>No transactions match the selected filters.</p>
                                    <a href="{{ route('stock-movements.index') }}">
                                        Clear filters
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->hasPages())
            <div class="stock-movement-pagination">
                {{ $movements->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
