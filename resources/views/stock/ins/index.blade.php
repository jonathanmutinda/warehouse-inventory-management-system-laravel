
@extends('layouts.app')

@section('title', 'Stock In - ' . config('app.name'))

@section('content')
<div class="stock-module-page stock-document-page stock-in-page">

    <div class="stock-document-heading">
        <div>
            <span class="stock-document-eyebrow">INVENTORY MANAGEMENT / RECEIVING</span>
            <h1>Stock In</h1>
            <p>Review received stock documents and monitor incoming inventory.</p>
        </div>

        <div class="stock-document-actions">
            <a href="{{ route('stock.index') }}" class="stock-document-btn stock-document-btn-light">
                <i class="bi bi-boxes"></i> Stock Overview
            </a>
            @can('permission', 'stock-in.create')
                <a href="{{ route('stock-ins.create') }}" class="stock-document-btn stock-document-btn-primary">
                    <i class="bi bi-plus-circle"></i> Create Stock In
                </a>
            @endcan
        </div>
    </div>

    <div class="stock-document-banner stock-in-banner">
        <div>
            <span>INCOMING INVENTORY</span>
            <h2>Record and review received stock.</h2>
            <p>Keep track of products received into your warehouses and maintain a clear record of incoming quantities.</p>
        </div>
        <div class="stock-document-banner-icon">
            <i class="bi bi-box-arrow-in-down"></i>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success stock-document-alert" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger stock-document-alert" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="card stock-document-filter-card">
        <div class="card-body">
            <div class="stock-document-section-heading">
                <span class="stock-document-section-icon"><i class="bi bi-funnel"></i></span>
                <div>
                    <h3>Filter Stock In Documents</h3>
                    <p>Search by warehouse, product or document date.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('stock-ins.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-3 col-md-6">
                        <label for="warehouse_id" class="form-label">Warehouse</label>
                        <select name="warehouse_id" id="warehouse_id" class="form-select @error('warehouse_id') is-invalid @enderror">
                            <option value="">All Warehouses</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected((string) ($filters['warehouse_id'] ?? '') === (string) $warehouse->id)>
                                    {{ $warehouse->name }} ({{ $warehouse->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('warehouse_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label for="product_id" class="form-label">Product</label>
                        <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror">
                            <option value="">All Products</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected((string) ($filters['product_id'] ?? '') === (string) $product->id)>
                                    {{ $product->name }} ({{ $product->sku }})
                                </option>
                            @endforeach
                        </select>
                        @error('product_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label for="date_from" class="form-label">Date From</label>
                        <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control @error('date_from') is-invalid @enderror">
                        @error('date_from') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label for="date_to" class="form-label">Date To</label>
                        <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control @error('date_to') is-invalid @enderror">
                        @error('date_to') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-lg-2 d-flex gap-2">
                        <button type="submit" class="stock-document-btn stock-document-btn-primary flex-fill">
                            <i class="bi bi-search"></i> Filter
                        </button>
                        <a href="{{ route('stock-ins.index') }}" class="stock-document-reset" title="Reset filters">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card stock-document-table-card">
        <div class="stock-document-table-heading">
            <div class="stock-document-section-heading mb-0">
                <span class="stock-document-section-icon stock-in-icon"><i class="bi bi-box-seam"></i></span>
                <div>
                    <h3>Received Stock Documents</h3>
                    <p>All recorded incoming stock transactions.</p>
                </div>
            </div>
            <span class="stock-document-count">{{ $stockIns->total() }} records</span>
        </div>

        <div class="table-responsive">
            <table class="table stock-document-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>DOCUMENT NO.</th>
                        <th>STOCK DATE</th>
                        <th>WAREHOUSE</th>
                        <th>CREATED BY</th>
                        <th class="text-end">TOTAL ITEMS</th>
                        <th class="text-end">TOTAL QUANTITY</th>
                        <th>CREATED AT</th>
                        <th class="text-end">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stockIns as $stockIn)
                        <tr>
                            <td><code class="stock-document-code">{{ $stockIn->document_no }}</code></td>
                            <td class="stock-document-date">{{ $stockIn->stock_date?->format('M d, Y') ?? '-' }}</td>
                            <td>
                                <div class="stock-document-primary-text">{{ $stockIn->warehouse?->name ?? 'N/A' }}</div>
                                <span class="stock-document-secondary-text">{{ $stockIn->warehouse?->code ?? 'N/A' }}</span>
                            </td>
                            <td>{{ $stockIn->creator?->name ?? 'System' }}</td>
                            <td class="text-end stock-document-number">{{ $stockIn->items->count() }}</td>
                            <td class="text-end stock-document-number stock-document-quantity">
                                {{ number_format((float) $stockIn->items->sum('quantity'), 4) }}
                            </td>
                            <td class="stock-document-created">{{ $stockIn->created_at?->format('Y-m-d H:i') ?? '-' }}</td>
                            <td class="text-end">
                                @can('permission', 'stock-in.view')
                                    <a href="{{ route('stock-ins.show', $stockIn) }}" class="stock-document-view-btn">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="stock-document-empty">
                                    <i class="bi bi-inbox"></i>
                                    <h4>No stock in documents found</h4>
                                    <p>Try changing your filters or create a new stock-in document.</p>
                                    <a href="{{ route('stock-ins.index') }}">Clear filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($stockIns->hasPages())
            <div class="stock-document-pagination">{{ $stockIns->links() }}</div>
        @endif
    </div>

</div>
@endsection
