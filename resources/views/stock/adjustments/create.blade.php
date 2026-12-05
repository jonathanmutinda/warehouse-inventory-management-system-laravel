
@extends('layouts.app')

@section('title', 'Stock Adjustment - ' . config('app.name'))

@section('content')
<div class="stock-adjustment-page">

    <div class="stock-adjustment-heading">
        <div>
            <span class="stock-adjustment-eyebrow">INVENTORY CONTROL</span>
            <h1>Stock Adjustment</h1>
            <p>Record opening stock or make controlled corrections to inventory quantities.</p>
        </div>

        <a href="{{ route('stock.index') }}" class="adjustment-back-btn">
            Back to Stock Overview
        </a>
    </div>

    <div class="stock-adjustment-banner">
        <div>
            <span class="banner-label">STOCK MANAGEMENT</span>
            <h2>Keep Your Inventory Accurate</h2>
            <p>
                Use this form to record opening balances, increase stock,
                or reduce stock when a correction is required.
            </p>
        </div>
        <div class="adjustment-banner-mark">SA</div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger adjustment-error-alert">
            <strong>Please check the form.</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('stock-adjustments.store') }}">
        @csrf

        <div class="adjustment-form-card">

            <div class="adjustment-form-header">
                <div>
                    <h3>Adjustment Information</h3>
                    <p>Complete the details below to record a stock adjustment.</p>
                </div>
                <span class="required-note">* Required fields</span>
            </div>

            <div class="adjustment-form-body">

                <div class="adjustment-section-label">
                    <span>01</span>
                    Product and Warehouse
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="warehouse_id" class="form-label">
                            Warehouse <span class="text-danger">*</span>
                        </label>

                        <select
                            name="warehouse_id"
                            id="warehouse_id"
                            class="form-select adjustment-input @error('warehouse_id') is-invalid @enderror"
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
                    </div>

                    <div class="col-md-6">
                        <label for="product_id" class="form-label">
                            Product <span class="text-danger">*</span>
                        </label>

                        <select
                            name="product_id"
                            id="product_id"
                            class="form-select adjustment-input @error('product_id') is-invalid @enderror"
                            required
                        >
                            <option value="">Select Product</option>
                            @foreach ($products as $product)
                                <option
                                    value="{{ $product->id }}"
                                    @selected((string) old('product_id') === (string) $product->id)
                                >
                                    {{ $product->name }} ({{ $product->sku }})
                                </option>
                            @endforeach
                        </select>

                        @error('product_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="adjustment-section-label">
                    <span>02</span>
                    Adjustment Details
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label for="movement_type" class="form-label">
                            Movement Type <span class="text-danger">*</span>
                        </label>

                        <select
                            name="movement_type"
                            id="movement_type"
                            class="form-select adjustment-input @error('movement_type') is-invalid @enderror"
                            required
                        >
                            <option value="">Select Movement Type</option>
                            <option value="opening_balance" @selected(old('movement_type') === 'opening_balance')>
                                Opening Balance
                            </option>
                            <option value="adjustment_in" @selected(old('movement_type') === 'adjustment_in')>
                                Adjustment In
                            </option>
                            <option value="adjustment_out" @selected(old('movement_type') === 'adjustment_out')>
                                Adjustment Out
                            </option>
                        </select>

                        @error('movement_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <small class="adjustment-help-text">
                            Choose whether stock is being introduced, increased or reduced.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label for="quantity" class="form-label">
                            Quantity <span class="text-danger">*</span>
                        </label>

                        <input
                            type="number"
                            name="quantity"
                            id="quantity"
                            value="{{ old('quantity') }}"
                            class="form-control adjustment-input @error('quantity') is-invalid @enderror"
                            step="0.0001"
                            min="0.0001"
                            placeholder="Enter quantity"
                            required
                        >

                        @error('quantity')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <small class="adjustment-help-text">
                            Enter a quantity greater than zero.
                        </small>
                    </div>
                </div>

                <div class="adjustment-section-label">
                    <span>03</span>
                    Additional Information
                </div>

                <div class="mb-2">
                    <label for="remarks" class="form-label">Remarks</label>

                    <textarea
                        name="remarks"
                        id="remarks"
                        rows="4"
                        class="form-control adjustment-input @error('remarks') is-invalid @enderror"
                        placeholder="Explain the reason for this adjustment..."
                    >{{ old('remarks') }}</textarea>

                    @error('remarks')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <small class="adjustment-help-text">
                        Add a short explanation to help with future stock reviews and audits.
                    </small>
                </div>

            </div>

            <div class="adjustment-form-footer">
                <a href="{{ route('stock.index') }}" class="adjustment-cancel-btn">
                    Cancel
                </a>

                <button type="submit" class="adjustment-save-btn">
                    Save Stock Adjustment
                </button>
            </div>

        </div>
    </form>

</div>
@endsection
