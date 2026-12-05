@extends('layouts.app')

@section('title', 'Edit Purchase Order - ' . config('app.name'))

@section('content')
<div class="purchase-order-page">

    <div class="purchase-order-heading">
        <div>
            <span class="purchase-order-eyebrow">PURCHASING</span>
            <h1>Edit Purchase Order</h1>
            <p>Update the details of this draft purchase order.</p>
        </div>

        <a href="{{ route('purchase-orders.show', $purchaseOrder) }}"
           class="purchase-order-back">
            ← Back to Purchase Order
        </a>
    </div>

    <form method="POST"
          action="{{ route('purchase-orders.update', $purchaseOrder) }}"
          class="purchase-order-form-card">
        @csrf
        @method('PUT')

        <div class="purchase-order-form-heading">
            <div>
                <h5>Update Purchase Order</h5>
                <p>Order reference: {{ $purchaseOrder->po_number }}</p>
            </div>
            <span class="purchase-order-form-icon edit-icon">✎</span>
        </div>

        <div class="purchase-order-form-body">
            @include('purchase-orders._form')
        </div>

        <div class="purchase-order-form-footer">
            <a href="{{ route('purchase-orders.show', $purchaseOrder) }}"
               class="purchase-order-cancel">
                Cancel
            </a>
            <button type="submit" class="purchase-order-primary">
                Update Purchase Order
            </button>
        </div>
    </form>
</div>
@endsection