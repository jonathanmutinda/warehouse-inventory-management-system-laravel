
@extends('layouts.app')

@section('title', 'Dashboard - ' . config('app.name'))
@section('page-title', 'Dashboard')

@section('content')

@php
    $dashboardData = $dashboardData ?? [];
    $totals = $dashboardData['totals'] ?? [];
    $purchaseOrders = $dashboardData['purchaseOrders'] ?? [];
    $stockWorkflows = $dashboardData['stockWorkflows'] ?? [];
    $lowStockProducts = collect($dashboardData['lowStockProducts'] ?? []);
    $recentStockMovements = collect($dashboardData['recentStockMovements'] ?? []);

    $summaryIcons = [
        'products' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 8 12 4l8 4v9l-8 4-8-4V8Z" stroke="currentColor" stroke-width="1.8"/><path d="m4 8 8 4 8-4M12 12v9" stroke="currentColor" stroke-width="1.8"/></svg>',
        'categories' => '<svg viewBox="0 0 24 24" fill="none"><path d="m12 4 8 4-8 4-8-4 8-4ZM4 12l8 4 8-4M4 16l8 4 8-4" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>',
        'suppliers' => '<svg viewBox="0 0 24 24" fill="none"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z" stroke="currentColor" stroke-width="1.8"/><circle cx="7" cy="18" r="2" stroke="currentColor" stroke-width="1.8"/><circle cx="17" cy="18" r="2" stroke="currentColor" stroke-width="1.8"/></svg>',
        'warehouses' => '<svg viewBox="0 0 24 24" fill="none"><path d="m3 10 9-5 9 5v10H3V10Z" stroke="currentColor" stroke-width="1.8"/><path d="M7 20v-7h10v7M12 13v7" stroke="currentColor" stroke-width="1.8"/></svg>',
        'total-stock' => '<svg viewBox="0 0 24 24" fill="none"><path d="m12 4 8 4-8 4-8-4 8-4ZM4 12l8 4 8-4M4 16l8 4 8-4" stroke="currentColor" stroke-width="1.8"/></svg>',
        'reserved-stock' => '<svg viewBox="0 0 24 24" fill="none"><rect x="5" y="10" width="14" height="11" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3" stroke="currentColor" stroke-width="1.8"/></svg>',
        'available-stock' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 8 12 4l8 4v9l-8 4-8-4V8Z" stroke="currentColor" stroke-width="1.8"/><path d="m9 13 2 2 4-4" stroke="currentColor" stroke-width="1.8"/></svg>',
    ];

    $summaryCards = [
        ['label' => 'Total Products', 'value' => data_get($totals, 'products', 0), 'format' => 'integer', 'icon' => 'products', 'tone' => 'blue'],
        ['label' => 'Categories', 'value' => data_get($totals, 'categories', 0), 'format' => 'integer', 'icon' => 'categories', 'tone' => 'purple'],
        ['label' => 'Suppliers', 'value' => data_get($totals, 'suppliers', 0), 'format' => 'integer', 'icon' => 'suppliers', 'tone' => 'teal'],
        ['label' => 'Warehouses', 'value' => data_get($totals, 'warehouses', 0), 'format' => 'integer', 'icon' => 'warehouses', 'tone' => 'orange'],
        ['label' => 'Total Stock', 'value' => data_get($totals, 'stock_quantity', 0), 'format' => 'decimal4', 'icon' => 'total-stock', 'tone' => 'blue'],
        ['label' => 'Reserved Stock', 'value' => data_get($totals, 'reserved_quantity', 0), 'format' => 'decimal4', 'icon' => 'reserved-stock', 'tone' => 'orange'],
        ['label' => 'Available Stock', 'value' => data_get($totals, 'available_quantity', 0), 'format' => 'decimal4', 'icon' => 'available-stock', 'tone' => 'teal'],
    ];

    $purchaseOrderStatusLabels = [
        'draft' => 'Draft',
        'approved' => 'Approved',
        'partially_received' => 'Partially Received',
        'received' => 'Received',
        'cancelled' => 'Cancelled',
    ];

    $purchaseOrderStatusClasses = [
        'draft' => 'draft',
        'approved' => 'approved',
        'partially_received' => 'partial',
        'received' => 'received',
        'cancelled' => 'cancelled',
    ];

    $stockWorkflowLabels = [
        'stock_in' => 'Stock In',
        'stock_out' => 'Stock Out',
        'stock_transfer' => 'Stock Transfer',
    ];

    $movementTypeLabels = [
        'opening_balance' => 'Opening Balance',
        'adjustment_in' => 'Adjustment In',
        'adjustment_out' => 'Adjustment Out',
        'purchase_in' => 'Purchase In',
        'stock_in' => 'Stock In',
        'stock_out' => 'Stock Out',
        'transfer_in' => 'Transfer In',
        'transfer_out' => 'Transfer Out',
    ];
@endphp

<style>
.inventory-dashboard {
    color: #263449;
    font-size: 14px;
}
.inventory-dashboard * {
    box-sizing: border-box;
}
.inventory-dashboard .dashboard-welcome {
    background:
        radial-gradient(circle at 90% 15%, rgba(239, 68, 68, .35), transparent 30%),
        linear-gradient(115deg, #075985 0%, #0284c7 45%, #38bdf8 78%, #7dd3fc 100%);
    color: #fff;
    border-radius: 16px;
    padding: 27px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
    box-shadow: 0 8px 24px rgba(2, 132, 199, .18);
    position: relative;
    overflow: hidden;
}

.inventory-dashboard .welcome-label {
    color: #e0f2fe;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.inventory-dashboard .welcome-title {
    color: #fff;
    font-size: 25px;
    font-weight: 750;
    margin: 0 0 7px;
}

.inventory-dashboard .welcome-description {
    color: #f0f9ff;
    font-size: 13px;
    margin: 0;
}

.inventory-dashboard .welcome-user {
    background: rgba(255, 255, 255, .17);
    border: 1px solid rgba(255, 255, 255, .35);
    border-radius: 12px;
    padding: 15px 19px;
    min-width: 210px;
    backdrop-filter: blur(8px);
}

.inventory-dashboard .welcome-user small {
    display: block;
    color: #e0f2fe;
    margin-bottom: 5px;
}

.inventory-dashboard .welcome-user strong {
    display: block;
    font-size: 14px;
    color: #fff;
}

.inventory-dashboard .welcome-user span {
    color: #f0f9ff;
    font-size: 12px;
    overflow-wrap: anywhere;
}

.inventory-dashboard .section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 15px;
}
.inventory-dashboard .section-heading h2 {
    color: #172b4d;
    font-size: 16px;
    font-weight: 750;
    margin: 0;
}
.inventory-dashboard .section-heading p {
    color: #8995a7;
    font-size: 12px;
    margin: 4px 0 0;
}
.inventory-dashboard .metric-card-new {
    background: #fff;
    border: 1px solid #e9edf4;
    border-radius: 13px;
    padding: 18px;
    height: 100%;
    min-height: 125px;
    transition: transform .2s ease, box-shadow .2s ease;
}
.inventory-dashboard .metric-card-new:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(32, 52, 86, .07);
}
.inventory-dashboard .metric-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 13px;
}
.inventory-dashboard .metric-label-new {
    color: #8290a3;
    font-size: 12px;
    font-weight: 600;
}
.inventory-dashboard .metric-icon-new {
    width: 39px;
    height: 39px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 11px;
}
.inventory-dashboard .metric-icon-new svg {
    width: 21px;
    height: 21px;
}
.inventory-dashboard .metric-value-new {
    color: #172b4d;
    font-size: 25px;
    line-height: 1.2;
    font-weight: 750;
    letter-spacing: -.6px;
    overflow-wrap: anywhere;
}
.inventory-dashboard .tone-blue .metric-icon-new { background: #eaf1ff; color: #2563eb; }
.inventory-dashboard .tone-purple .metric-icon-new { background: #f2edff; color: #7c3aed; }
.inventory-dashboard .tone-teal .metric-icon-new { background: #e5f8f4; color: #0d9488; }
.inventory-dashboard .tone-orange .metric-icon-new { background: #fff3e6; color: #ea580c; }

.inventory-dashboard .panel-new {
    background: #fff;
    border: 1px solid #e9edf4;
    border-radius: 13px;
    height: 100%;
    overflow: hidden;
}
.inventory-dashboard .panel-heading {
    padding: 19px 21px;
    border-bottom: 1px solid #edf0f5;
}
.inventory-dashboard .panel-heading h2 {
    color: #172b4d;
    font-size: 15px;
    font-weight: 750;
    margin: 0 0 5px;
}
.inventory-dashboard .panel-heading p {
    color: #8a96a8;
    font-size: 12px;
    margin: 0;
}
.inventory-dashboard .panel-content {
    padding: 20px;
}
.inventory-dashboard .status-tile-new {
    border: 1px solid #edf0f5;
    border-radius: 10px;
    padding: 15px;
    background: #fff;
    min-height: 76px;
}
.inventory-dashboard .status-label {
    display: inline-flex;
    align-items: center;
    border-radius: 6px;
    padding: 5px 9px;
    font-size: 11px;
    font-weight: 700;
}
.inventory-dashboard .status-label.draft { background: #f1f3f6; color: #64748b; }
.inventory-dashboard .status-label.approved { background: #eaf1ff; color: #2563eb; }
.inventory-dashboard .status-label.partial { background: #fff4df; color: #b7791f; }
.inventory-dashboard .status-label.received { background: #e5f8f0; color: #0f9668; }
.inventory-dashboard .status-label.cancelled { background: #feecec; color: #dc2626; }
.inventory-dashboard .status-count {
    color: #172b4d;
    font-size: 21px;
    font-weight: 750;
}
.inventory-dashboard .workflow-tile-new {
    background: #f7f9fc;
    border: 1px solid #edf0f5;
    border-radius: 10px;
    padding: 17px 14px;
    height: 100%;
}
.inventory-dashboard .workflow-tile-new span {
    color: #8995a7;
    font-size: 12px;
    display: block;
    margin-bottom: 9px;
}
.inventory-dashboard .workflow-tile-new strong {
    color: #172b4d;
    font-size: 25px;
    font-weight: 750;
}
.inventory-dashboard .access-status-new {
    border-top: 1px solid #edf0f5;
    padding-top: 17px;
    margin-top: 20px;
}
.inventory-dashboard .access-title {
    font-size: 12px;
    color: #8290a3;
    font-weight: 700;
    margin-bottom: 10px;
}
.inventory-dashboard .access-chip-new {
    display: inline-flex;
    border-radius: 20px;
    padding: 6px 11px;
    font-size: 11px;
    font-weight: 650;
}
.inventory-dashboard .access-chip-new.success { background: #e5f8f0; color: #0f9668; }
.inventory-dashboard .access-chip-new.primary { background: #eaf1ff; color: #2563eb; }

.inventory-dashboard .table-panel {
    background: #fff;
    border: 1px solid #e9edf4;
    border-radius: 13px;
    overflow: hidden;
    margin-bottom: 22px;
}
.inventory-dashboard .table-panel-header {
    padding: 19px 21px;
    border-bottom: 1px solid #edf0f5;
}
.inventory-dashboard .table-panel-header h2 {
    color: #172b4d;
    font-size: 15px;
    font-weight: 750;
    margin: 0 0 5px;
}
.inventory-dashboard .table-panel-header p {
    color: #8a96a8;
    font-size: 12px;
    margin: 0;
}
.inventory-dashboard .table-responsive {
    width: 100%;
}
.inventory-dashboard .modern-table-new {
    width: 100%;
    margin: 0;
    border-collapse: collapse;
    white-space: nowrap;
}
.inventory-dashboard .modern-table-new thead th {
    background: #f8fafc;
    color: #77869b;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: .55px;
    text-transform: uppercase;
    padding: 13px 17px;
    border-bottom: 1px solid #edf0f5;
}
.inventory-dashboard .modern-table-new tbody td {
    color: #526176;
    font-size: 12px;
    padding: 14px 17px;
    border-bottom: 1px solid #f0f2f6;
    vertical-align: middle;
}
.inventory-dashboard .modern-table-new tbody tr:last-child td {
    border-bottom: 0;
}
.inventory-dashboard .modern-table-new tbody tr:hover {
    background: #fafcff;
}
.inventory-dashboard .table-primary-text {
    color: #263b59;
    font-weight: 650;
}
.inventory-dashboard .table-secondary-text {
    color: #9aa5b4;
    font-size: 11px;
    margin-top: 3px;
}
.inventory-dashboard .sku-label {
    background: #f2f5fa;
    color: #526176;
    padding: 4px 7px;
    border-radius: 5px;
    font-size: 11px;
}
.inventory-dashboard .movement-badge {
    background: #eef4ff;
    color: #3265b5;
    padding: 5px 9px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 700;
}
.inventory-dashboard .empty-state-new {
    padding: 40px 15px;
    text-align: center;
    white-space: normal;
}
.inventory-dashboard .empty-state-new .empty-icon {
    width: 45px;
    height: 45px;
    background: #f1f5fb;
    color: #8295b0;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
}
.inventory-dashboard .empty-state-new .empty-icon svg {
    width: 22px;
    height: 22px;
}
.inventory-dashboard .empty-state-new strong {
    display: block;
    color: #42536b;
    font-size: 13px;
    margin-bottom: 5px;
}
.inventory-dashboard .empty-state-new span {
    color: #98a3b3;
    font-size: 12px;
}
@media(max-width: 767px) {
    .inventory-dashboard .dashboard-welcome {
        padding: 22px;
        flex-direction: column;
        align-items: flex-start;
    }
    .inventory-dashboard .welcome-title {
        font-size: 21px;
    }
    .inventory-dashboard .welcome-user {
        width: 100%;
    }
    .inventory-dashboard .metric-value-new {
        font-size: 22px;
    }
}


/* Sky-blue and soft-red blended dashboard cards */
.inventory-dashboard .metric-card-new {
    background: linear-gradient(125deg, #e0f2fe 0%, #dbeafe 48%, #fee2e2 100%);
    border: 1px solid #cfe5f5;
    box-shadow: 0 3px 12px rgba(37, 99, 235, .045);
}
.inventory-dashboard .metric-card-new:nth-child(even) {
    background: linear-gradient(125deg, #fee2e2 0%, #eaf2ff 52%, #bae6fd 100%);
}
.inventory-dashboard .metric-label-new {
    color: #475569;
}
.inventory-dashboard .metric-value-new {
    color: #17324f;
}
.inventory-dashboard .metric-icon-new {
    background: rgba(255, 255, 255, .72) !important;
    border: 1px solid rgba(255, 255, 255, .85);
}
.inventory-dashboard .metric-card-new:hover {
    box-shadow: 0 10px 24px rgba(30, 64, 175, .10);
}

.inventory-dashboard .status-tile-new {
    background: linear-gradient(120deg, #e0f2fe 0%, #eff6ff 55%, #fee2e2 100%);
    border: 1px solid #d7e7f4;
}
.inventory-dashboard .status-tile-new:nth-child(even) {
    background: linear-gradient(120deg, #fee2e2 0%, #f0f7ff 52%, #bae6fd 100%);
}
.inventory-dashboard .status-count {
    color: #17324f;
}

.inventory-dashboard .workflow-tile-new {
    background: linear-gradient(135deg, #e0f2fe 0%, #dbeafe 52%, #fee2e2 100%);
    border: 1px solid #d3e5f3;
}
.inventory-dashboard .workflow-tile-new:nth-child(even) {
    background: linear-gradient(135deg, #fee2e2 0%, #eff6ff 52%, #bae6fd 100%);
}
.inventory-dashboard .workflow-tile-new span {
    color: #52657d;
}
.inventory-dashboard .workflow-tile-new strong {
    color: #17324f;
}

</style>

<div class="inventory-dashboard">

    {{-- Welcome banner --}}
    <section class="dashboard-welcome">
        <div>
            <div class="welcome-label">Inventory overview</div>
            <h1 class="welcome-title">Welcome to your Dashboard</h1>
            <p class="welcome-description">
                Monitor your products, purchasing activities and warehouse stock at a glance.
            </p>
        </div>

        <div class="welcome-user">
            <small>Currently signed in as</small>
            <strong>{{ auth()->user()->name }}</strong>
            <span>{{ auth()->user()->email }}</span>
        </div>
    </section>

    {{-- Summary statistics --}}
    <div class="section-heading">
        <div>
            <h2>Inventory Summary</h2>
            <p>A snapshot of your inventory records and stock levels.</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ($summaryCards as $card)
            <div class="col-6 col-xl-3">
                <div class="metric-card-new tone-{{ $card['tone'] }}">
                    <div class="metric-top">
                        <span class="metric-label-new">{{ $card['label'] }}</span>
                        <span class="metric-icon-new">
                            {!! $summaryIcons[$card['icon']] ?? '' !!}
                        </span>
                    </div>
                    <div class="metric-value-new">
                        @if ($card['format'] === 'decimal4')
                            {{ number_format((float) $card['value'], 4) }}
                        @else
                            {{ number_format((int) $card['value']) }}
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Purchasing and stock workflows --}}
    <div class="row g-4 mb-4">

        <div class="col-lg-6">
            <div class="panel-new">
                <div class="panel-heading">
                    <h2>Purchase Orders</h2>
                    <p>Overview of your purchase order statuses.</p>
                </div>

                <div class="panel-content">
                    <div class="row g-3">
                        @foreach ($purchaseOrderStatusLabels as $status => $label)
                            <div class="col-sm-6">
                                <div class="status-tile-new d-flex align-items-center justify-content-between gap-2">
                                    <span class="status-label {{ $purchaseOrderStatusClasses[$status] ?? 'draft' }}">
                                        {{ $label }}
                                    </span>
                                    <span class="status-count">
                                        {{ number_format((int) data_get($purchaseOrders, $status, 0)) }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="panel-new">
                <div class="panel-heading">
                    <h2>Stock Workflows</h2>
                    <p>Warehouse stock document activity.</p>
                </div>

                <div class="panel-content">
                    <div class="row g-3">
                        @foreach ($stockWorkflowLabels as $workflow => $label)
                            <div class="col-sm-4 col-6">
                                <div class="workflow-tile-new">
                                    <span>{{ $label }}</span>
                                    <strong>
                                        {{ number_format((int) data_get($stockWorkflows, $workflow, 0)) }}
                                    </strong>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="access-status-new">
                        <div class="access-title">System access</div>
                        <div class="d-flex flex-wrap gap-2">
                            @can('permission', 'dashboard.view')
                                <span class="access-chip-new success">
                                    Dashboard permission verified
                                </span>
                            @endcan

                            @can('role', 'super-admin')
                                <span class="access-chip-new primary">
                                    Super Admin access enabled
                                </span>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Low stock products --}}
    <div class="table-panel">
        <div class="table-panel-header">
            <h2>Low Stock Products</h2>
            <p>Products at or below their configured reorder threshold.</p>
        </div>

        <div class="table-responsive">
            <table class="modern-table-new">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th class="text-end">Current Stock</th>
                        <th class="text-end">Reserved Quantity</th>
                        <th class="text-end">Available Quantity</th>
                        <th class="text-end">Reorder Level</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lowStockProducts as $product)
                        <tr>
                            <td>
                                <span class="table-primary-text">
                                    {{ data_get($product, 'name', 'N/A') }}
                                </span>
                            </td>
                            <td>
                                <code class="sku-label">{{ data_get($product, 'sku', 'N/A') }}</code>
                            </td>
                            <td class="text-end">
                                {{ number_format((float) data_get($product, 'current_stock', 0), 4) }}
                            </td>
                            <td class="text-end">
                                {{ number_format((float) data_get($product, 'reserved_quantity', 0), 4) }}
                            </td>
                            <td class="text-end">
                                {{ number_format((float) data_get($product, 'available_quantity', 0), 4) }}
                            </td>
                            <td class="text-end">
                                {{ number_format((float) data_get($product, 'reorder_level', 0), 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state-new">
                                    <div class="empty-icon">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="m12 4 8.5 15h-17L12 4Z" stroke="currentColor" stroke-width="1.7"/>
                                            <path d="M12 9v4.5M12 17h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                    <strong>No low stock products found</strong>
                                    <span>Your inventory is currently above the configured reorder thresholds.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent stock movements --}}
    <div class="table-panel">
        <div class="table-panel-header">
            <h2>Recent Stock Movements</h2>
            <p>Latest inventory activity across your products and warehouses.</p>
        </div>

        <div class="table-responsive">
            <table class="modern-table-new">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Warehouse</th>
                        <th>Movement Type</th>
                        <th class="text-end">Quantity</th>
                        <th>Created By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentStockMovements as $movement)
                        @php
                            $canReadLoadedRelations = is_object($movement) && method_exists($movement, 'relationLoaded');
                            $product = $canReadLoadedRelations && $movement->relationLoaded('product') ? $movement->product : null;
                            $warehouse = $canReadLoadedRelations && $movement->relationLoaded('warehouse') ? $movement->warehouse : null;
                            $creator = $canReadLoadedRelations && $movement->relationLoaded('creator') ? $movement->creator : null;
                            $movementDate = data_get($movement, 'created_at');
                            $movementType = data_get($movement, 'movement_type', '');
                        @endphp

                        <tr>
                            <td>
                                {{ is_object($movementDate) && method_exists($movementDate, 'format') ? $movementDate->format('Y-m-d H:i') : ($movementDate ?: '-') }}
                            </td>
                            <td>
                                <div class="table-primary-text">{{ $product?->name ?? 'N/A' }}</div>
                                <div class="table-secondary-text">{{ $product?->sku ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <div class="table-primary-text">{{ $warehouse?->name ?? 'N/A' }}</div>
                                <div class="table-secondary-text">{{ $warehouse?->code ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <span class="movement-badge">
                                    {{ $movementTypeLabels[$movementType] ?? ucfirst(str_replace('_', ' ', $movementType)) }}
                                </span>
                            </td>
                            <td class="text-end">
                                {{ number_format((float) data_get($movement, 'quantity', 0), 4) }}
                            </td>
                            <td>{{ $creator?->name ?? 'System' }}</td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state-new">
                                    <div class="empty-icon">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="M6 6.5h12M6 12h12M6 17.5h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                            <path d="m15.5 15.5 2 2 3-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                    <strong>No recent stock movements found</strong>
                                    <span>New warehouse activity will appear here as stock moves.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
