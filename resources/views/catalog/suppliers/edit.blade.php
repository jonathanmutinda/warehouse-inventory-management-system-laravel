@extends('layouts.app')

@section('title', 'Edit Supplier - ' . config('app.name'))

@section('content')
<div class="master-page supplier-page">

    <div class="master-heading">
        <div>
            <span class="master-eyebrow">PRODUCT CATALOG</span>
            <h1>Edit Supplier</h1>
            <p>Update supplier contact and account information.</p>
        </div>

        <a href="{{ route('suppliers.index') }}" class="master-back-btn">
            ← Back to Suppliers
        </a>
    </div>

    <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
        @csrf
        @method('PUT')

        <div class="master-form-card">
            <div class="master-form-header">
                <div>
                    <h5>Update Supplier Information</h5>
                    <p>Editing: {{ $supplier->name }}</p>
                </div>
                <span class="master-form-icon edit-icon">✎</span>
            </div>

            <div class="master-form-body">
                @include('catalog.suppliers._form', ['supplier' => $supplier])
            </div>

            <div class="master-form-footer">
                <a href="{{ route('suppliers.index') }}" class="master-cancel-btn">Cancel</a>
                <button type="submit" class="master-primary-btn">Update Supplier</button>
            </div>
        </div>
    </form>
</div>
@endsection