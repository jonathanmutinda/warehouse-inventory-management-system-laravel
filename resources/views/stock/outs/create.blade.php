
@extends('layouts.app')

@section('title', 'Create Stock Out - ' . config('app.name'))

@section('content')
@php
    $oldItems = old('items');

    $items = is_array($oldItems) && $oldItems !== []
        ? $oldItems
        : [['product_id' => '', 'quantity' => '', 'remarks' => '']];
@endphp

<div class="stock-entry-page stock-out-create-page">

    <div class="stock-entry-heading">
        <div>
            <span class="stock-entry-eyebrow stock-out-eyebrow">INVENTORY OPERATIONS</span>
            <h1>Issue Stock</h1>
            <p>Record products and quantities issued from your warehouse.</p>
        </div>

        <a href="{{ route('stock-outs.index') }}" class="stock-entry-back">
            &larr; Back to Stock Out
        </a>
    </div>

    <div class="stock-entry-banner stock-out-banner">
        <div>
            <span class="stock-entry-banner-label">GOODS ISSUING</span>
            <h2>Record Outgoing Inventory</h2>
            <p>
                Document products leaving the warehouse, record quantities
                and keep a clear history of stock issued.
            </p>
        </div>
        <div class="stock-entry-banner-mark">OUT</div>
    </div>

    @if ($warehouses->isEmpty())
        <div class="alert alert-warning stock-entry-alert">
            Please create an active warehouse before creating a stock out document.
        </div>
    @endif

    @if ($products->isEmpty())
        <div class="alert alert-warning stock-entry-alert">
            Please create an active product before creating a stock out document.
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger stock-entry-alert">
            <strong>Please correct the following errors:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('stock-outs.store') }}" id="stock-out-form">
        @csrf

        <div class="stock-entry-card">

            <div class="stock-entry-card-heading">
                <div>
                    <h3>Issuing Information</h3>
                    <p>Enter the details for this stock issue.</p>
                </div>
                <span>* Required fields</span>
            </div>

            <div class="stock-entry-card-body">

                <div class="stock-entry-section-title stock-out-section-title">
                    <span>01</span>
                    Warehouse and Date
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="warehouse_id" class="form-label">
                            Issuing Warehouse <span class="text-danger">*</span>
                        </label>

                        <select
                            name="warehouse_id"
                            id="warehouse_id"
                            class="form-select stock-entry-input @error('warehouse_id') is-invalid @enderror"
                            required
                        >
                            <option value="">Select Warehouse</option>
                            @foreach ($warehouses as $warehouse)
                                <option
                                    value="{{ $warehouse->id }}"
                                    @selected((string) old('warehouse_id') === (string) $warehouse->id)
                                >
                                    {{ $warehouse->name }} ({{ $warehouse->code }})
                                </option>
                            @endforeach
                        </select>

                        @error('warehouse_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <small class="stock-entry-help">
                            Select the warehouse from which stock will be issued.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label for="stock_date" class="form-label">
                            Issue Date <span class="text-danger">*</span>
                        </label>

                        <input
                            type="date"
                            name="stock_date"
                            id="stock_date"
                            value="{{ old('stock_date', now()->toDateString()) }}"
                            class="form-control stock-entry-input @error('stock_date') is-invalid @enderror"
                            required
                        >

                        @error('stock_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label for="remarks" class="form-label">Document Remarks</label>

                    <textarea
                        name="remarks"
                        id="remarks"
                        rows="3"
                        class="form-control stock-entry-input @error('remarks') is-invalid @enderror"
                        placeholder="Enter the reason for issuing stock, recipient or other relevant details..."
                    >{{ old('remarks') }}</textarea>

                    @error('remarks')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="stock-entry-divider"></div>

                <div class="stock-entry-items-heading">
                    <div>
                        <div class="stock-entry-section-title stock-out-section-title mb-1">
                            <span>02</span>
                            Products to Issue
                        </div>
                        <p>Add each product and its issued quantity.</p>
                    </div>

                    <button type="button" class="stock-entry-add-btn stock-out-add-btn" id="add-stock-out-item">
                        <span>+</span> Add Product
                    </button>
                </div>

                @error('items')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror

                <div id="stock-out-items">
                    @foreach ($items as $index => $item)
                        <div class="stock-entry-item-row" data-item-row>

                            <div class="stock-entry-item-number stock-out-item-number">
                                {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                            </div>

                            <div class="row g-3 align-items-end flex-grow-1">

                                <div class="col-lg-5">
                                    <label for="items_{{ $index }}_product_id" class="form-label">
                                        Product <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="items[{{ $index }}][product_id]"
                                        id="items_{{ $index }}_product_id"
                                        class="form-select stock-entry-input @error('items.'.$index.'.product_id') is-invalid @enderror"
                                        required
                                    >
                                        <option value="">Select Product</option>
                                        @foreach ($products as $product)
                                            <option
                                                value="{{ $product->id }}"
                                                @selected((string) ($item['product_id'] ?? '') === (string) $product->id)
                                            >
                                                {{ $product->name }} ({{ $product->sku }})
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('items.'.$index.'.product_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-lg-3">
                                    <label for="items_{{ $index }}_quantity" class="form-label">
                                        Issued Quantity <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="number"
                                        name="items[{{ $index }}][quantity]"
                                        id="items_{{ $index }}_quantity"
                                        value="{{ $item['quantity'] ?? '' }}"
                                        class="form-control stock-entry-input @error('items.'.$index.'.quantity') is-invalid @enderror"
                                        step="0.0001"
                                        min="0.0001"
                                        placeholder="0.0000"
                                        required
                                    >

                                    @error('items.'.$index.'.quantity')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-lg-3">
                                    <label for="items_{{ $index }}_remarks" class="form-label">
                                        Item Remarks
                                    </label>

                                    <input
                                        type="text"
                                        name="items[{{ $index }}][remarks]"
                                        id="items_{{ $index }}_remarks"
                                        value="{{ $item['remarks'] ?? '' }}"
                                        class="form-control stock-entry-input @error('items.'.$index.'.remarks') is-invalid @enderror"
                                        placeholder="Optional"
                                    >

                                    @error('items.'.$index.'.remarks')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-lg-1">
                                    <button type="button" class="stock-entry-remove-btn js-remove-item" title="Remove product">
                                        &times;
                                    </button>
                                </div>

                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="stock-entry-items-summary stock-out-items-summary">
                    <div>
                        <span>Products added</span>
                        <strong id="stock-out-item-count">{{ count($items) }}</strong>
                    </div>
                    <small>At least one product is required.</small>
                </div>

            </div>

            <div class="stock-entry-footer">
                <a href="{{ route('stock-outs.index') }}" class="stock-entry-cancel-btn">
                    Cancel
                </a>

                <button type="submit" class="stock-entry-submit-btn stock-out-submit-btn">
                    Save Stock Out
                </button>
            </div>
        </div>
    </form>

    <template id="stock-out-item-template">
        <div class="stock-entry-item-row" data-item-row>
            <div class="stock-entry-item-number stock-out-item-number"></div>

            <div class="row g-3 align-items-end flex-grow-1">
                <div class="col-lg-5">
                    <label class="form-label" for="items___INDEX___product_id">
                        Product <span class="text-danger">*</span>
                    </label>

                    <select
                        name="items[__INDEX__][product_id]"
                        id="items___INDEX___product_id"
                        class="form-select stock-entry-input"
                        required
                    >
                        <option value="">Select Product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}">
                                {{ $product->name }} ({{ $product->sku }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3">
                    <label class="form-label" for="items___INDEX___quantity">
                        Issued Quantity <span class="text-danger">*</span>
                    </label>

                    <input
                        type="number"
                        name="items[__INDEX__][quantity]"
                        id="items___INDEX___quantity"
                        class="form-control stock-entry-input"
                        step="0.0001"
                        min="0.0001"
                        placeholder="0.0000"
                        required
                    >
                </div>

                <div class="col-lg-3">
                    <label class="form-label" for="items___INDEX___remarks">Item Remarks</label>
                    <input
                        type="text"
                        name="items[__INDEX__][remarks]"
                        id="items___INDEX___remarks"
                        class="form-control stock-entry-input"
                        placeholder="Optional"
                    >
                </div>

                <div class="col-lg-1">
                    <button type="button" class="stock-entry-remove-btn js-remove-item" title="Remove product">
                        &times;
                    </button>
                </div>
            </div>
        </div>
    </template>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('stock-out-items');
    const template = document.getElementById('stock-out-item-template');
    const addButton = document.getElementById('add-stock-out-item');
    const countDisplay = document.getElementById('stock-out-item-count');

    let nextIndex = container.querySelectorAll('[data-item-row]').length;

    function updateRows() {
        const rows = container.querySelectorAll('[data-item-row]');

        rows.forEach(function (row, index) {
            row.querySelector('.stock-entry-item-number').textContent =
                String(index + 1).padStart(2, '0');
        });

        countDisplay.textContent = rows.length;
    }

    addButton.addEventListener('click', function () {
        const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        container.insertAdjacentHTML('beforeend', html);
        updateRows();
    });

    container.addEventListener('click', function (event) {
        const button = event.target.closest('.js-remove-item');

        if (!button) return;

        if (container.querySelectorAll('[data-item-row]').length === 1) {
            alert('At least one stock out item is required.');
            return;
        }

        button.closest('[data-item-row]').remove();
        updateRows();
    });

    updateRows();
});
</script>
@endsection
