
@extends('layouts.app')

@section('title', 'Stock Out - ' . config('app.name'))

@section('content')
<div class="stock-module-page stock-document-page stock-out-page">

    <div class="stock-document-heading">
        <div>
            <span class="stock-document-eyebrow">INVENTORY MANAGEMENT / ISSUING</span>
            <h1>Stock Out</h1>
            <p>Review issued stock documents and monitor outgoing inventory.</p>
        </div>

        <div class="stock-document-actions">
            <a href="{{ route('stock.index') }}" class="stock-document-btn stock-document-btn-light">
                <i class="bi bi-boxes"></i> Stock Overview
            </a>
            @can('permission', 'stock-out.create')
                <a href="{{ route('stock-outs.create') }}" class="stock-document-btn stock-document-btn-primary stock-out-create-btn">
                    <i class="bi bi-plus-circle"></i> Create Stock Out
                </a>
            @endcan
        </div>
    </div>

    <div class="stock-document-banner stock-out-banner">
        <div>
            <span>OUTGOING INVENTORY</span>
            <h2>Track every stock issue.</h2>
            <p>Review products issued from your warehouses and keep an accurate history of outgoing stock transactions.</p>
        </div>
        <div class="stock-document-banner-icon">
            <i class="bi bi-box-arrow-up-right"></i>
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
                <span class="stock-document-section-icon stock-out-icon"><i class="bi bi-funnel"></i></span>
                <div>
                    <h3>Filter Stock Out Documents</h3>
                    <p>Find issued stock by warehouse, product or date.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('stock-outs.index') }}">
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
                        <a href="{{ route('stock-outs.index') }}" class="stock-document-reset" title="Reset filters">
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
                <span class="stock-document-section-icon stock-out-icon"><i class="bi bi-box-arrow-up-right"></i></span>
                <div>
                    <h3>Issued Stock Documents</h3>
                    <p>All recorded outgoing stock transactions.</p>
                </div>
            </div>
            <span class="stock-document-count stock-out-count">{{ $stockOuts->total() }} records</span>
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
                    @forelse ($stockOuts as $stockOut)
                        <tr>
                            <td><code class="stock-document-code">{{ $stockOut->document_no }}</code></td>
                            <td class="stock-document-date">{{ $stockOut->stock_date?->format('M d, Y') ?? '-' }}</td>
                            <td>
                                <div class="stock-document-primary-text">{{ $stockOut->warehouse?->name ?? 'N/A' }}</div>
                                <span class="stock-document-secondary-text">{{ $stockOut->warehouse?->code ?? 'N/A' }}</span>
                            </td>
                            <td>{{ $stockOut->creator?->name ?? 'System' }}</td>
                            <td class="text-end stock-document-number">{{ $stockOut->items->count() }}</td>
                            <td class="text-end stock-document-number stock-document-out-quantity">
                                {{ number_format((float) $stockOut->items->sum('quantity'), 4) }}
                            </td>
                            <td class="stock-document-created">{{ $stockOut->created_at?->format('Y-m-d H:i') ?? '-' }}</td>
                            <td class="text-end">
                                @can('permission', 'stock-out.view')
                                    <a href="{{ route('stock-outs.show', $stockOut) }}" class="stock-document-view-btn stock-out-view-btn">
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
                                    <h4>No stock out documents found</h4>
                                    <p>Try changing your filters or create a new stock-out document.</p>
                                    <a href="{{ route('stock-outs.index') }}">Clear filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($stockOuts->hasPages())
            <div class="stock-document-pagination">{{ $stockOuts->links() }}</div>
        @endif
    </div>

</div>
@endsection
