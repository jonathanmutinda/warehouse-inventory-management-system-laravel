
@extends('layouts.app')

@section('title', 'Create Stock Transfer - ' . config('app.name'))

@section('content')
@php
    $oldItems = old('items');

    if (is_array($oldItems) && $oldItems !== []) {
        $items = $oldItems;
    } else {
        $items = [
            [
                'product_id' => '',
                'quantity' => '',
                'remarks' => '',
            ],
        ];
    }
@endphp

<div class="stock-transfer-create-page">

    <div class="transfer-create-heading">
        <div>
            <span class="transfer-eyebrow">INVENTORY OPERATIONS</span>
            <h1>Create Stock Transfer</h1>
            <p>Move products between warehouses and maintain accurate stock records.</p>
        </div>

        <a href="{{ route('stock-transfers.index') }}" class="transfer-back-btn">
            <span>&larr;</span> Back to Transfers
        </a>
    </div>

    <div class="transfer-create-banner">
        <div class="transfer-banner-content">
            <span class="transfer-banner-label">WAREHOUSE MANAGEMENT</span>
            <h2>Move Stock With Confidence</h2>
            <p>
                Select the sending and receiving warehouses, add the products
                and quantities, then save your transfer document.
            </p>
        </div>

        <div class="transfer-banner-icon">ST</div>
    </div>

    @if ($warehouses->count() < 2)
        <div class="alert alert-warning transfer-warning">
            <strong>Warehouse requirement:</strong>
            Please create at least two active warehouses before creating a stock transfer document.
        </div>
    @endif

    @if ($products->isEmpty())
        <div class="alert alert-warning transfer-warning">
            <strong>Product requirement:</strong>
            Please create an active product before creating a stock transfer document.
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger transfer-validation-alert">
            <strong>Please correct the following errors:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('stock-transfers.store') }}"
          id="stock-transfer-form">

        @csrf

        <div class="transfer-create-card">

            <div class="transfer-card-heading">
                <div>
                    <h3>Transfer Information</h3>
                    <p>Provide the basic details of this warehouse transfer.</p>
                </div>
                <span class="transfer-required-note">* Required fields</span>
            </div>

            <div class="transfer-card-body">

                <div class="transfer-section-heading">
                    <span>01</span>
                    Warehouse Route
                </div>

                <div class="transfer-route-panel">
                    <div class="row g-4 align-items-center">

                        <div class="col-lg-5">
                            <label for="from_warehouse_id" class="form-label">
                                From Warehouse <span class="text-danger">*</span>
                            </label>

                            <select
                                name="from_warehouse_id"
                                id="from_warehouse_id"
                                class="form-select transfer-input @error('from_warehouse_id') is-invalid @enderror"
                                required
                            >
                                <option value="">Select Source Warehouse</option>

                                @foreach ($warehouses as $warehouse)
                                    <option
                                        value="{{ $warehouse->id }}"
                                        @selected((string) old('from_warehouse_id') === (string) $warehouse->id)
                                    >
                                        {{ $warehouse->name }} ({{ $warehouse->code }})
                                    </option>
                                @endforeach
                            </select>

                            @error('from_warehouse_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <small class="transfer-help">
                                Warehouse where the stock will be taken from.
                            </small>
                        </div>

                        <div class="col-lg-2">
                            <div class="transfer-direction">
                                <span>&rarr;</span>
                                <small>TRANSFER</small>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <label for="to_warehouse_id" class="form-label">
                                To Warehouse <span class="text-danger">*</span>
                            </label>

                            <select
                                name="to_warehouse_id"
                                id="to_warehouse_id"
                                class="form-select transfer-input @error('to_warehouse_id') is-invalid @enderror"
                                required
                            >
                                <option value="">Select Destination Warehouse</option>

                                @foreach ($warehouses as $warehouse)
                                    <option
                                        value="{{ $warehouse->id }}"
                                        @selected((string) old('to_warehouse_id') === (string) $warehouse->id)
                                    >
                                        {{ $warehouse->name }} ({{ $warehouse->code }})
                                    </option>
                                @endforeach
                            </select>

                            @error('to_warehouse_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <small class="transfer-help">
                                Warehouse that will receive the stock.
                            </small>
                        </div>

                    </div>

                    <div id="warehouse-selection-message" class="transfer-selection-message" aria-live="polite">
                        Select two different warehouses for this transfer.
                    </div>
                </div>

                <div class="row g-4 mt-2 mb-4">
                    <div class="col-md-6">
                        <label for="transfer_date" class="form-label">
                            Transfer Date <span class="text-danger">*</span>
                        </label>

                        <input
                            type="date"
                            name="transfer_date"
                            id="transfer_date"
                            value="{{ old('transfer_date', now()->toDateString()) }}"
                            class="form-control transfer-input @error('transfer_date') is-invalid @enderror"
                            required
                        >

                        @error('transfer_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="remarks" class="form-label">
                            Transfer Remarks
                        </label>

                        <input
                            type="text"
                            name="remarks"
                            id="remarks"
                            value="{{ old('remarks') }}"
                            class="form-control transfer-input @error('remarks') is-invalid @enderror"
                            placeholder="Optional transfer description"
                        >

                        @error('remarks')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="transfer-divider"></div>

                <div class="transfer-items-heading">
                    <div>
                        <div class="transfer-section-heading mb-1">
                            <span>02</span>
                            Products to Transfer
                        </div>
                        <p>Add the products and quantities to be moved.</p>
                    </div>

                    <button
                        type="button"
                        class="transfer-add-item-btn"
                        id="add-stock-transfer-item"
                    >
                        <span>+</span> Add Product
                    </button>
                </div>

                @error('items')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror

                <div id="stock-transfer-items">

                    @foreach ($items as $index => $item)
                        <div class="transfer-product-row" data-item-row>

                            <div class="transfer-product-number">
                                {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                            </div>

                            <div class="row g-3 align-items-end flex-grow-1">

                                <div class="col-lg-5">
                                    <label
                                        for="items_{{ $index }}_product_id"
                                        class="form-label"
                                    >
                                        Product <span class="text-danger">*</span>
                                    </label>

                                    <select
                                        name="items[{{ $index }}][product_id]"
                                        id="items_{{ $index }}_product_id"
                                        class="form-select transfer-input @error('items.'.$index.'.product_id') is-invalid @enderror"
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
                                    <label
                                        for="items_{{ $index }}_quantity"
                                        class="form-label"
                                    >
                                        Quantity <span class="text-danger">*</span>
                                    </label>

                                    <input
                                        type="number"
                                        name="items[{{ $index }}][quantity]"
                                        id="items_{{ $index }}_quantity"
                                        value="{{ $item['quantity'] ?? '' }}"
                                        class="form-control transfer-input @error('items.'.$index.'.quantity') is-invalid @enderror"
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
                                    <label
                                        for="items_{{ $index }}_remarks"
                                        class="form-label"
                                    >
                                        Item Remarks
                                    </label>

                                    <input
                                        type="text"
                                        name="items[{{ $index }}][remarks]"
                                        id="items_{{ $index }}_remarks"
                                        value="{{ $item['remarks'] ?? '' }}"
                                        class="form-control transfer-input @error('items.'.$index.'.remarks') is-invalid @enderror"
                                        placeholder="Optional"
                                    >

                                    @error('items.'.$index.'.remarks')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-lg-1">
                                    <button
                                        type="button"
                                        class="transfer-remove-item-btn js-remove-item"
                                        title="Remove product"
                                    >
                                        &times;
                                    </button>
                                </div>

                            </div>
                        </div>
                    @endforeach

                </div>

                <div class="transfer-items-summary">
                    <div>
                        <span class="transfer-summary-label">Products added</span>
                        <strong id="transfer-item-count">{{ count($items) }}</strong>
                    </div>
                    <small>At least one product is required.</small>
                </div>

            </div>

            <div class="transfer-form-footer">
                <a href="{{ route('stock-transfers.index') }}" class="transfer-cancel-btn">
                    Cancel
                </a>

                <button type="submit" class="transfer-submit-btn">
                    Save Stock Transfer
                </button>
            </div>

        </div>
    </form>

    <template id="stock-transfer-item-template">
        <div class="transfer-product-row" data-item-row>

            <div class="transfer-product-number"></div>

            <div class="row g-3 align-items-end flex-grow-1">

                <div class="col-lg-5">
                    <label class="form-label" for="items___INDEX___product_id">
                        Product <span class="text-danger">*</span>
                    </label>

                    <select
                        name="items[__INDEX__][product_id]"
                        id="items___INDEX___product_id"
                        class="form-select transfer-input"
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
                        Quantity <span class="text-danger">*</span>
                    </label>

                    <input
                        type="number"
                        name="items[__INDEX__][quantity]"
                        id="items___INDEX___quantity"
                        class="form-control transfer-input"
                        step="0.0001"
                        min="0.0001"
                        placeholder="0.0000"
                        required
                    >
                </div>

                <div class="col-lg-3">
                    <label class="form-label" for="items___INDEX___remarks">
                        Item Remarks
                    </label>

                    <input
                        type="text"
                        name="items[__INDEX__][remarks]"
                        id="items___INDEX___remarks"
                        class="form-control transfer-input"
                        placeholder="Optional"
                    >
                </div>

                <div class="col-lg-1">
                    <button
                        type="button"
                        class="transfer-remove-item-btn js-remove-item"
                        title="Remove product"
                    >
                        &times;
                    </button>
                </div>

            </div>
        </div>
    </template>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('stock-transfer-form');
    const fromWarehouse = document.getElementById('from_warehouse_id');
    const toWarehouse = document.getElementById('to_warehouse_id');
    const itemsContainer = document.getElementById('stock-transfer-items');
    const itemTemplate = document.getElementById('stock-transfer-item-template');
    const addItemButton = document.getElementById('add-stock-transfer-item');
    const itemCount = document.getElementById('transfer-item-count');
    const warehouseMessage = document.getElementById('warehouse-selection-message');

    let nextItemIndex = itemsContainer.querySelectorAll('[data-item-row]').length;

    function updateItemRows() {
        const rows = itemsContainer.querySelectorAll('[data-item-row]');

        rows.forEach(function (row, index) {
            const number = row.querySelector('.transfer-product-number');

            if (number) {
                number.textContent = String(index + 1).padStart(2, '0');
            }
        });

        itemCount.textContent = rows.length;
    }

    function validateWarehouses() {
        const sameWarehouse =
            fromWarehouse.value !== '' &&
            fromWarehouse.value === toWarehouse.value;

        if (sameWarehouse) {
            warehouseMessage.textContent =
                'Source and destination warehouses must be different.';
            warehouseMessage.classList.add('is-invalid-selection');
            toWarehouse.classList.add('is-invalid');
        } else {
            warehouseMessage.textContent =
                'Select two different warehouses for this transfer.';
            warehouseMessage.classList.remove('is-invalid-selection');
            toWarehouse.classList.remove('is-invalid');
        }

        return !sameWarehouse;
    }

    fromWarehouse.addEventListener('change', validateWarehouses);
    toWarehouse.addEventListener('change', validateWarehouses);

    form.addEventListener('submit', function (event) {
        if (!validateWarehouses()) {
            event.preventDefault();
            toWarehouse.focus();
            return;
        }

        if (itemsContainer.querySelectorAll('[data-item-row]').length === 0) {
            event.preventDefault();
            alert('At least one stock transfer item is required.');
        }
    });

    addItemButton.addEventListener('click', function () {
        const html = itemTemplate.innerHTML.replaceAll(
            '__INDEX__',
            String(nextItemIndex++)
        );

        itemsContainer.insertAdjacentHTML('beforeend', html);
        updateItemRows();
    });

    itemsContainer.addEventListener('click', function (event) {
        const removeButton = event.target.closest('.js-remove-item');

        if (!removeButton) {
            return;
        }

        if (itemsContainer.querySelectorAll('[data-item-row]').length === 1) {
            alert('At least one stock transfer item is required.');
            return;
        }

        removeButton.closest('[data-item-row]').remove();
        updateItemRows();
    });

    updateItemRows();
    validateWarehouses();
});
</script>
@endsection
