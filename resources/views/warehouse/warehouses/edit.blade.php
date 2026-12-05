@extends('layouts.app')

@section('title', 'Edit Warehouse - ' . config('app.name'))

@section('content')
<div class="master-page warehouse-page">

    <div class="master-heading">
        <div>
            <span class="master-eyebrow">WAREHOUSE MANAGEMENT</span>
            <h1>Edit Warehouse</h1>
            <p>Update warehouse location and contact details.</p>
        </div>

        <a href="{{ route('warehouses.index') }}" class="master-back-btn">
            ← Back to Warehouses
        </a>
    </div>

    <form method="POST" action="{{ route('warehouses.update', $warehouse) }}">
        @csrf
        @method('PUT')

        <div class="master-form-card">
            <div class="master-form-header">
                <div>
                    <h5>Update Warehouse Information</h5>
                    <p>Editing: {{ $warehouse->name }}</p>
                </div>
                <span class="master-form-icon edit-icon">✎</span>
            </div>

            <div class="master-form-body">
                @include('warehouse.warehouses._form', ['warehouse' => $warehouse])
            </div>

            <div class="master-form-footer">
                <a href="{{ route('warehouses.index') }}" class="master-cancel-btn">Cancel</a>
                <button type="submit" class="master-primary-btn">Update Warehouse</button>
            </div>
        </div>
    </form>
</div>
@endsection