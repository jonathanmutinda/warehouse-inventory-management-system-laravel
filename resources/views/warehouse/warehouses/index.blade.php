@extends('layouts.app')

@section('title', 'Warehouses - ' . config('app.name'))

@section('content')
<div class="master-page warehouse-page">

    <div class="master-heading">
        <div>
            <span class="master-eyebrow">WAREHOUSE MANAGEMENT</span>
            <h1>Warehouses</h1>
            <p>Manage warehouse locations and contact information.</p>
        </div>

        @can('permission', 'warehouses.create')
            <a href="{{ route('warehouses.create') }}" class="master-primary-btn">
                + Add Warehouse
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @php
        $totalWarehouses = $warehouses->total();
        $activeWarehouses = \App\Models\Warehouse::where('is_active', true)->count();
        $inactiveWarehouses = \App\Models\Warehouse::where('is_active', false)->count();
    @endphp

    <div class="master-summary-grid">
        <div class="master-summary-card summary-blue">
            <div class="master-summary-icon">W</div>
            <div>
                <span>Total Warehouses</span>
                <h3>{{ number_format($totalWarehouses) }}</h3>
                <small>All registered locations</small>
            </div>
        </div>

        <div class="master-summary-card summary-green">
            <div class="master-summary-icon">✓</div>
            <div>
                <span>Active Warehouses</span>
                <h3>{{ number_format($activeWarehouses) }}</h3>
                <small>Currently operational</small>
            </div>
        </div>

        <div class="master-summary-card summary-red">
            <div class="master-summary-icon">!</div>
            <div>
                <span>Inactive Warehouses</span>
                <h3>{{ number_format($inactiveWarehouses) }}</h3>
                <small>Currently disabled</small>
            </div>
        </div>
    </div>

    <div class="master-table-card">
        <div class="master-table-header">
            <div>
                <h5>Warehouse Directory</h5>
                <p>View and manage your warehouse locations</p>
            </div>
            <span class="master-count">{{ $totalWarehouses }} warehouses</span>
        </div>

        <div class="table-responsive">
            <table class="table master-modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Warehouse Code</th>
                        <th>Warehouse Name</th>
                        <th>City</th>
                        <th>Contact Person</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($warehouses as $warehouse)
                        <tr>
                            <td class="master-row-number">
                                {{ $warehouses->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <code class="master-code">{{ $warehouse->code }}</code>
                            </td>

                            <td>
                                <div class="master-name-cell">
                                    <span class="master-record-icon">W</span>
                                    <strong>{{ $warehouse->name }}</strong>
                                </div>
                            </td>

                            <td>{{ $warehouse->city ?: '—' }}</td>
                            <td>{{ $warehouse->contact_person ?: '—' }}</td>

                            <td>
                                @if ($warehouse->is_active)
                                    <span class="master-status status-active">Active</span>
                                @else
                                    <span class="master-status status-inactive">Inactive</span>
                                @endif
                            </td>

                            <td>
                                <div class="master-actions">
                                    @can('permission', 'warehouses.view')
                                        <a href="{{ route('warehouses.show', $warehouse) }}"
                                           class="master-action-btn action-view">View</a>
                                    @endcan

                                    @can('permission', 'warehouses.update')
                                        <a href="{{ route('warehouses.edit', $warehouse) }}"
                                           class="master-action-btn action-edit">Edit</a>
                                    @endcan

                                    @can('permission', 'warehouses.delete')
                                        <form method="POST"
                                              action="{{ route('warehouses.destroy', $warehouse) }}"
                                              onsubmit="return confirm('Delete this warehouse?');">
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
                            <td colspan="7" class="master-empty">
                                <div class="master-empty-icon">W</div>
                                <h6>No warehouses found</h6>
                                <p>Add your first warehouse location to get started.</p>
                                @can('permission', 'warehouses.create')
                                    <a href="{{ route('warehouses.create') }}" class="master-primary-btn">
                                        Add Warehouse
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($warehouses->hasPages())
            <div class="master-pagination">
                {{ $warehouses->links() }}
            </div>
        @endif
    </div>
</div>
@endsection