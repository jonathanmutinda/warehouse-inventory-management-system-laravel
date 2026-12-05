@extends('layouts.app')

@section('title', 'Create Supplier - ' . config('app.name'))

@section('content')
<div class="master-page supplier-page">

    <div class="master-heading">
        <div>
            <span class="master-eyebrow">PRODUCT CATALOG</span>
            <h1>Add Supplier</h1>
            <p>Register a new supplier and enter their contact details.</p>
        </div>

        <a href="{{ route('suppliers.index') }}" class="master-back-btn">
            ← Back to Suppliers
        </a>
    </div>

    <form method="POST" action="{{ route('suppliers.store') }}">
        @csrf

        <div class="master-form-card">
            <div class="master-form-header">
                <div>
                    <h5>Supplier Information</h5>
                    <p>Complete the supplier details below.</p>
                </div>
                <span class="master-form-icon">+</span>
            </div>

            <div class="master-form-body">
                @include('catalog.suppliers._form')
            </div>

            <div class="master-form-footer">
                <a href="{{ route('suppliers.index') }}" class="master-cancel-btn">Cancel</a>
                <button type="submit" class="master-primary-btn">Save Supplier</button>
            </div>
        </div>
    </form>
</div>
@endsection