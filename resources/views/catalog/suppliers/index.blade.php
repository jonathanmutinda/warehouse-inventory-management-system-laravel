@extends('layouts.app')

@section('title', 'Suppliers - ' . config('app.name'))

@section('content')
<div class="master-page supplier-page">

    <div class="master-heading">
        <div>
            <span class="master-eyebrow">PRODUCT CATALOG</span>
            <h1>Suppliers</h1>
            <p>Manage supplier contacts, account balances and records.</p>
        </div>

        @can('permission', 'suppliers.create')
            <a href="{{ route('suppliers.create') }}" class="master-primary-btn">
                + Add Supplier
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @php
        $totalSuppliers = $suppliers->total();
        $activeSuppliers = \App\Models\Supplier::where('is_active', true)->count();
        $inactiveSuppliers = \App\Models\Supplier::where('is_active', false)->count();
    @endphp

    <div class="master-summary-grid">
        <div class="master-summary-card summary-blue">
            <div class="master-summary-icon">S</div>
            <div>
                <span>Total Suppliers</span>
                <h3>{{ number_format($totalSuppliers) }}</h3>
                <small>All registered suppliers</small>
            </div>
        </div>

        <div class="master-summary-card summary-green">
            <div class="master-summary-icon">✓</div>
            <div>
                <span>Active Suppliers</span>
                <h3>{{ number_format($activeSuppliers) }}</h3>
                <small>Currently available suppliers</small>
            </div>
        </div>

        <div class="master-summary-card summary-red">
            <div class="master-summary-icon">!</div>
            <div>
                <span>Inactive Suppliers</span>
                <h3>{{ number_format($inactiveSuppliers) }}</h3>
                <small>Currently disabled suppliers</small>
            </div>
        </div>
    </div>

    <div class="master-table-card">
        <div class="master-table-header">
            <div>
                <h5>Supplier Directory</h5>
                <p>Supplier contact information and account balances</p>
            </div>
            <span class="master-count">{{ $totalSuppliers }} suppliers</span>
        </div>

        <div class="table-responsive">
            <table class="table master-modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Supplier</th>
                        <th>Company</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Current Balance</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="master-row-number">
                                {{ $suppliers->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <div class="master-name-cell">
                                    <span class="master-record-icon">S</span>
                                    <strong>{{ $supplier->name }}</strong>
                                </div>
                            </td>

                            <td>{{ $supplier->company_name ?: '—' }}</td>
                            <td>{{ $supplier->email ?: '—' }}</td>
                            <td>{{ $supplier->phone ?: '—' }}</td>

                            <td class="master-money">
                                {{ number_format((float) $supplier->current_balance, 2) }}
                            </td>

                            <td>
                                @if ($supplier->is_active)
                                    <span class="master-status status-active">Active</span>
                                @else
                                    <span class="master-status status-inactive">Inactive</span>
                                @endif
                            </td>

                            <td>
                                <div class="master-actions">
                                    @can('permission', 'suppliers.view')
                                        <a href="{{ route('suppliers.show', $supplier) }}"
                                           class="master-action-btn action-view">View</a>
                                    @endcan

                                    @can('permission', 'suppliers.update')
                                        <a href="{{ route('suppliers.edit', $supplier) }}"
                                           class="master-action-btn action-edit">Edit</a>
                                    @endcan

                                    @can('permission', 'suppliers.delete')
                                        <form method="POST"
                                              action="{{ route('suppliers.destroy', $supplier) }}"
                                              onsubmit="return confirm('Delete this supplier?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="master-action-btn action-delete">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="master-empty">
                                <div class="master-empty-icon">S</div>
                                <h6>No suppliers found</h6>
                                <p>Add your first supplier to get started.</p>
                                @can('permission', 'suppliers.create')
                                    <a href="{{ route('suppliers.create') }}" class="master-primary-btn">
                                        Add Supplier
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suppliers->hasPages())
            <div class="master-pagination">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection