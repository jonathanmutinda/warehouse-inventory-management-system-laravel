@extends('layouts.app')

@section('title', 'Supplier Details - ' . config('app.name'))

@section('content')
<div class="master-page supplier-page">

    <div class="master-heading">
        <div>
            <span class="master-eyebrow">PRODUCT CATALOG</span>
            <h1>Supplier Details</h1>
            <p>Review supplier contact and account information.</p>
        </div>

        <div class="master-heading-actions">
            <a href="{{ route('suppliers.index') }}" class="master-back-btn">← Back</a>

            @can('permission', 'suppliers.update')
                <a href="{{ route('suppliers.edit', $supplier) }}" class="master-primary-btn">
                    Edit Supplier
                </a>
            @endcan
        </div>
    </div>

    <div class="master-detail-card">
        <div class="master-detail-banner">
            <div class="master-detail-symbol">S</div>

            <div class="master-detail-heading">
                <span>SUPPLIER PROFILE</span>
                <h2>{{ $supplier->name }}</h2>
                <p>{{ $supplier->company_name ?: 'Individual Supplier' }}</p>
            </div>

            @if ($supplier->is_active)
                <span class="master-status status-active">Active</span>
            @else
                <span class="master-status status-inactive">Inactive</span>
            @endif
        </div>

        <div class="master-detail-body">
            <div class="master-detail-section-title">
                <h5>Contact Information</h5>
                <p>Supplier communication and identification details.</p>
            </div>

            <div class="master-detail-grid">
                <div class="master-detail-item">
                    <span>Supplier Name</span>
                    <strong>{{ $supplier->name }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Company Name</span>
                    <strong>{{ $supplier->company_name ?: '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Email Address</span>
                    <strong>{{ $supplier->email ?: '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Phone Number</span>
                    <strong>{{ $supplier->phone ?: '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Tax Number</span>
                    <strong>{{ $supplier->tax_number ?: '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Status</span>
                    <strong>{{ $supplier->is_active ? 'Active' : 'Inactive' }}</strong>
                </div>

                <div class="master-detail-item full-width">
                    <span>Address</span>
                    <strong>{{ $supplier->address ?: 'No address provided.' }}</strong>
                </div>
            </div>

            <div class="master-detail-section-title master-section-spaced">
                <h5>Account Balances</h5>
                <p>Balances currently recorded on this supplier profile.</p>
            </div>

            <div class="master-balance-grid">
                <div class="master-balance-box">
                    <span>Opening Balance</span>
                    <strong>{{ number_format((float) $supplier->opening_balance, 2) }}</strong>
                </div>

                <div class="master-balance-box current-balance">
                    <span>Current Balance</span>
                    <strong>{{ number_format((float) $supplier->current_balance, 2) }}</strong>
                </div>
            </div>

            <div class="master-detail-section-title master-section-spaced">
                <h5>Record Information</h5>
            </div>

            <div class="master-detail-grid">
                <div class="master-detail-item">
                    <span>Created At</span>
                    <strong>{{ $supplier->created_at?->format('M d, Y h:i A') ?? '—' }}</strong>
                </div>

                <div class="master-detail-item">
                    <span>Last Updated</span>
                    <strong>{{ $supplier->updated_at?->format('M d, Y h:i A') ?? '—' }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection