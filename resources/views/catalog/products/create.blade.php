
@extends('layouts.app')

@section('title', 'Create Product - ' . config('app.name'))

@section('content')
<div class="inventory-page product-form-page">

    <div class="page-heading">
        <div>
            <span class="page-eyebrow">PRODUCT CATALOG</span>
            <h2>Add New Product</h2>
            <p>Register a new product in your inventory.</p>
        </div>

        <a href="{{ route('products.index') }}" class="btn product-back-btn">
            ← Back to Products
        </a>
    </div>

    <form method="POST" action="{{ route('products.store') }}" class="product-form-card">
        @csrf

        <div class="product-form-header">
            <div class="form-heading-icon">+</div>
            <div>
                <h5>Product Information</h5>
                <p>Enter the product details below.</p>
            </div>
        </div>

        <div class="product-form-body">
            @include('catalog.products._form')
        </div>

        <div class="product-form-footer">
            <a href="{{ route('products.index') }}" class="btn product-cancel-btn">
                Cancel
            </a>
            <button type="submit" class="btn product-primary-btn">
                Save Product
            </button>
        </div>
    </form>
</div>
@endsection
