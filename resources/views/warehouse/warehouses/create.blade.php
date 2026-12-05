@extends('layouts.app')

@section('title', 'Create Warehouse - ' . config('app.name'))

@section('content')
<div class="master-page warehouse-page">

    <div class="master-heading">
        <div>
            <span class="master-eyebrow">WAREHOUSE MANAGEMENT</span>
            <h1>Add Warehouse</h1>
            <p>Register a new warehouse location.</p>
        </div>

        <a href="{{ route('warehouses.index') }}" class="master-back-btn">
            ← Back to Warehouses
        </a>
    </div>

    <form method="POST" action="{{ route('warehouses.store') }}">
        @csrf

        <div class="master-form-card">
            <div class="master-form-header">
                <div>
                    <h5>Warehouse Information</h5>
                    <p>Enter the warehouse details below.</p>
                </div>
                <span class="master-form-icon">+</span>
            </div>

            <div class="master-form-body">
                @include('warehouse.warehouses._form')
            </div>

            <div class="master-form-footer">
                <a href="{{ route('warehouses.index') }}" class="master-cancel-btn">Cancel</a>
                <button type="submit" class="master-primary-btn">Save Warehouse</button>
            </div>
        </div>
    </form>
</div>
@endsection