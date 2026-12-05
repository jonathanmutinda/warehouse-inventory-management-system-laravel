@extends('layouts.app')

@section('title', 'Warehouse Details - ' . config('app.name'))

@section('content')
<div class="master-page warehouse-page">

    <div class="master-heading">
        <div>
            <span class="master-eyebrow">WAREHOUSE MANAGEMENT</span>
            <h1>Warehouse Details</h1>
            <p>Review warehouse location and contact information.</p>
        </div>

        <div class="master-heading-actions">
            <a href="{{ route('warehouses.index') }}" class="master-back-btn">← Back</a>

            @can('permission', 'warehouses.update')
                <a href="{{ route('warehouses.edit', $warehouse) }}" class="master-primary-btn">
                    Edit Warehouse
                </a>
            @endcan
        </div>
    </div>

    <div class="master-detail-card">
        <div class="master-detail-banner">
            <div class="master-detail-symbol">W</div>

            <div class="master-detail-heading">
                <span>WAREHOUSE PROFILE</span>
                <h2>{{ $warehouse->name }}</h2>
                <p>Warehouse Code: {{ $warehouse->code }}</p>
            </div>

            @if ($warehouse->is_active)
                <span class="master-status status-active">Active</span>
            @else
                <span class="master-status status-inactive">Inactive</span>
            @endif
        </div>

        <div class="master-detail-body">
            <div class="master-detail-section-title">
                <h5>Warehouse Information</h5>
                <p>Location and identification details.</p>
            </div>

            <div class="master-detail-grid">
                <div class="master-detail-item">
                    <span>Warehouse Code</span>
                    <strong>{{ $warehouse->code }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Warehouse Name</span>
                    <strong>{{ $warehouse->name }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>City</span>
                    <strong>{{ $warehouse->city ?: '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Contact Person</span>
                    <strong>{{ $warehouse->contact_person ?: '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Phone Number</span>
                    <strong>{{ $warehouse->phone ?: '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Email Address</span>
                    <strong>{{ $warehouse->email ?: '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Status</span>
                    <strong>{{ $warehouse->is_active ? 'Active' : 'Inactive' }}</strong>
                </div>

                <div class="master-detail-item full-width">
                    <span>Address</span>
                    <strong>{{ $warehouse->address ?: 'No address provided.' }}</strong>
                </div>
            </div>

            <div class="master-detail-section-title master-section-spaced">
                <h5>Record Information</h5>
            </div>

            <div class="master-detail-grid">
                <div class="master-detail-item">
                    <span>Created At</span>
                    <strong>{{ $warehouse->created_at?->format('M d, Y h:i A') ?? '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Last Updated</span>
                    <strong>{{ $warehouse->updated_at?->format('M d, Y h:i A') ?? '—' }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection