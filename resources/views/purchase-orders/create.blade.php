@extends('layouts.app')

@section('title', 'Create Purchase Order - ' . config('app.name'))

@section('content')
<div class="purchase-order-page">

    <div class="purchase-order-heading">
        <div>
            <span class="purchase-order-eyebrow">PURCHASING</span>
            <h1>Create Purchase Order</h1>
            <p>Create a draft order from a supplier for a selected warehouse.</p>
        </div>

        <a href="{{ route('purchase-orders.index') }}" class="purchase-order-back">
            ← Back to Purchase Orders
        </a>
    </div>

    <form method="POST" action="{{ route('purchase-orders.store') }}"
          class="purchase-order-form-card">
        @csrf

        <div class="purchase-order-form-heading">
            <div>
                <h5>Purchase Order Information</h5>
                <p>Enter supplier, warehouse, dates and order items.</p>
            </div>
            <span class="purchase-order-form-icon">+</span>
        </div>

        <div class="purchase-order-form-body">
            @include('purchase-orders._form')
        </div>

        <div class="purchase-order-form-footer">
            <a href="{{ route('purchase-orders.index') }}" class="purchase-order-cancel">
                Cancel
            </a>
            <button type="submit" class="purchase-order-primary">
                Save Purchase Order
            </button>
        </div>
    </form>
</div>
@endsection