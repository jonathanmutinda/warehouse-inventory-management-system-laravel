
@extends('layouts.app')

@section('title', 'Edit Product - ' . config('app.name'))

@section('content')
<div class="inventory-page product-form-page">

    <div class="page-heading">
        <div>
            <span class="page-eyebrow">PRODUCT CATALOG</span>
            <h2>Edit Product</h2>
            <p>Update the information for {{ $product->name }}.</p>
        </div>

        <a href="{{ route('products.index') }}" class="btn product-back-btn">
            ← Back to Products
        </a>
    </div>

    <form method="POST" action="{{ route('products.update', $product) }}" class="product-form-card">
        @csrf
        @method('PUT')

        <div class="product-form-header">
            <div class="form-heading-icon edit-icon">✎</div>
            <div>
                <h5>Update Product Information</h5>
                <p>Modify the existing product details below.</p>
            </div>
        </div>

        <div class="product-form-body">
            @include('catalog.products._form', ['product' => $product])
        </div>

        <div class="product-form-footer">
            <a href="{{ route('products.index') }}" class="btn product-cancel-btn">
                Cancel
            </a>
            <button type="submit" class="btn product-primary-btn">
                Update Product
            </button>
        </div>
    </form>
</div>
@endsection
