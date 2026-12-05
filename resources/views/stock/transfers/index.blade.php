
@extends('layouts.app')

@section('title', 'Stock Transfers - ' . config('app.name'))

@section('content')
<div class="stock-module-page stock-document-page stock-transfer-page">

    <div class="stock-document-heading">
        <div>
            <span class="stock-document-eyebrow">INVENTORY MANAGEMENT / WAREHOUSE OPERATIONS</span>
            <h1>Stock Transfers</h1>
            <p>Monitor inventory transfers between your warehouses.</p>
        </div>

        <div class="stock-document-actions">
            <a href="{{ route('stock.index') }}" class="stock-document-btn stock-document-btn-light">
                <i class="bi bi-boxes"></i> Stock Overview
            </a>
            @can('permission', 'stock-transfer.create')
                <a href="{{ route('stock-transfers.create') }}" class="stock-document-btn stock-document-btn-primary">
                    <i class="bi bi-plus-circle"></i> Create Stock Transfer
                </a>
            @endcan
        </div>
    </div>

    <div class="stock-document-banner stock-transfer-banner">
        <div>
            <span>WAREHOUSE-TO-WAREHOUSE OPERATIONS</span>
            <h2>Move inventory where it is needed.</h2>
            <p>Review stock transfers between warehouses and maintain visibility of every recorded movement.</p>
        </div>
        <div class="stock-document-banner-icon">
            <i class="bi bi-arrow-left-right"></i>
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
                <span class="stock-document-section-icon stock-transfer-icon"><i class="bi bi-funnel"></i></span>
                <div>
                    <h3>Filter Stock Transfers</h3>
                    <p>Search transfers by source, destination, product or date.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('stock-transfers.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-3 col-md-6">
                        <label for="from_warehouse_id" class="form-label">From Warehouse</label>
                        <select name="from_warehouse_id" id="from_warehouse_id" class="form-select @error('from_warehouse_id') is-invalid @enderror">
                            <option value="">All Source Warehouses</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected((string) ($filters['from_warehouse_id'] ?? '') === (string) $warehouse->id)>
                                    {{ $warehouse->name }} ({{ $warehouse->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('from_warehouse_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label for="to_warehouse_id" class="form-label">To Warehouse</label>
                        <select name="to_warehouse_id" id="to_warehouse_id" class="form-select @error('to_warehouse_id') is-invalid @enderror">
                            <option value="">All Destination Warehouses</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected((string) ($filters['to_warehouse_id'] ?? '') === (string) $warehouse->id)>
                                    {{ $warehouse->name }} ({{ $warehouse->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('to_warehouse_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-lg-2 col-md-6">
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

                    <div class="col-12 d-flex justify-content-end gap-2">
                        <button type="submit" class="stock-document-btn stock-document-btn-primary">
                            <i class="bi bi-search"></i> Apply Filters
                        </button>
                        <a href="{{ route('stock-transfers.index') }}" class="stock-document-reset">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card stock-document-table-card">
        <div class="stock-document-table-heading">
            <div class="stock-document-section-heading mb-0">
                <span class="stock-document-section-icon stock-transfer-icon"><i class="bi bi-arrow-left-right"></i></span>
                <div>
                    <h3>Transfer Documents</h3>
                    <p>Recorded transfers between warehouse locations.</p>
                </div>
            </div>
            <span class="stock-document-count stock-transfer-count">{{ $stockTransfers->total() }} records</span>
        </div>

        <div class="table-responsive">
            <table class="table stock-document-table stock-transfer-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>DOCUMENT NO.</th>
                        <th>TRANSFER DATE</th>
                        <th>FROM WAREHOUSE</th>
                        <th>TO WAREHOUSE</th>
                        <th>CREATED BY</th>
                        <th class="text-end">TOTAL ITEMS</th>
                        <th class="text-end">TOTAL QUANTITY</th>
                        <th>CREATED AT</th>
                        <th class="text-end">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stockTransfers as $stockTransfer)
                        <tr>
                            <td><code class="stock-document-code">{{ $stockTransfer->document_no }}</code></td>
                            <td class="stock-document-date">{{ $stockTransfer->transfer_date?->format('M d, Y') ?? '-' }}</td>
                            <td>
                                <div class="stock-document-primary-text">{{ $stockTransfer->fromWarehouse?->name ?? 'N/A' }}</div>
                                <span class="stock-document-secondary-text">{{ $stockTransfer->fromWarehouse?->code ?? 'N/A' }}</span>
                            </td>
                            <td>
                                <div class="stock-document-primary-text">{{ $stockTransfer->toWarehouse?->name ?? 'N/A' }}</div>
                                <span class="stock-document-secondary-text">{{ $stockTransfer->toWarehouse?->code ?? 'N/A' }}</span>
                            </td>
                            <td>{{ $stockTransfer->creator?->name ?? 'System' }}</td>
                            <td class="text-end stock-document-number">{{ $stockTransfer->items->count() }}</td>
                            <td class="text-end stock-document-number stock-transfer-quantity">
                                {{ number_format((float) $stockTransfer->items->sum('quantity'), 4) }}
                            </td>
                            <td class="stock-document-created">{{ $stockTransfer->created_at?->format('Y-m-d H:i') ?? '-' }}</td>
                            <td class="text-end">
                                @can('permission', 'stock-transfer.view')
                                    <a href="{{ route('stock-transfers.show', $stockTransfer) }}" class="stock-document-view-btn">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="stock-document-empty">
                                    <i class="bi bi-arrow-left-right"></i>
                                    <h4>No stock transfers found</h4>
                                    <p>Try changing your filters or create a new transfer document.</p>
                                    <a href="{{ route('stock-transfers.index') }}">Clear filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($stockTransfers->hasPages())
            <div class="stock-document-pagination">{{ $stockTransfers->links() }}</div>
        @endif
    </div>

</div>
@endsection
