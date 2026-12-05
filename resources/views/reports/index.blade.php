
@extends('layouts.app')

@section('title', 'Reports - ' . config('app.name'))

@section('content')

<div class="inventory-report-page">

    <div class="report-page-heading">
        <div>
            <span class="report-eyebrow">INVENTORY MANAGEMENT</span>
            <h1>Reports & Analytics</h1>
            <p>Insights and performance monitoring for your warehouse operations.</p>
        </div>

        <div class="report-heading-icon">
            <i class="bi bi-bar-chart-line"></i>
        </div>
    </div>

    {{-- Welcome banner --}}
    <div class="report-welcome-card">
        <div>
            <span class="report-welcome-label">BUSINESS INTELLIGENCE</span>
            <h2>Turn Inventory Data Into Better Decisions</h2>
            <p>
                Gain valuable insights into your stock levels, purchasing activities
                and warehouse movements. Use these reports to monitor performance,
                identify opportunities and keep your operations running efficiently.
            </p>
        </div>

        <div class="report-welcome-icon">
            <i class="bi bi-clipboard-data"></i>
        </div>
    </div>

    {{-- Report cards --}}
    <div class="report-section-heading">
        <div>
            <h3>Explore Your Reports</h3>
            <p>Select a report to view detailed warehouse information.</p>
        </div>
    </div>

    <div class="report-shortcut-grid">

        <a href="{{ route('reports.inventory') }}" class="report-shortcut-card inventory-card">
            <span class="report-shortcut-icon blue">
                <i class="bi bi-box-seam"></i>
            </span>
            <div class="report-card-content">
                <h5>Inventory Report</h5>
                <p>Review stock quantities, product availability and warehouse balances.</p>
                <span class="report-shortcut-link">View report <i class="bi bi-arrow-right"></i></span>
            </div>
            <i class="bi bi-box-seam report-card-watermark"></i>
        </a>

        <a href="{{ route('reports.low-stock') }}" class="report-shortcut-card low-stock-card">
            <span class="report-shortcut-icon red">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </span>
            <div class="report-card-content">
                <h5>Low Stock Report</h5>
                <p>Identify products running low and determine which items need replenishment.</p>
                <span class="report-shortcut-link">View report <i class="bi bi-arrow-right"></i></span>
            </div>
            <i class="bi bi-exclamation-diamond report-card-watermark"></i>
        </a>

        <a href="{{ route('reports.purchase-orders') }}" class="report-shortcut-card purchase-card">
            <span class="report-shortcut-icon sky">
                <i class="bi bi-cart-check-fill"></i>
            </span>
            <div class="report-card-content">
                <h5>Purchase Order Report</h5>
                <p>Monitor supplier orders, purchasing history and receiving progress.</p>
                <span class="report-shortcut-link">View report <i class="bi bi-arrow-right"></i></span>
            </div>
            <i class="bi bi-cart3 report-card-watermark"></i>
        </a>

        <a href="{{ route('reports.stock-movements') }}" class="report-shortcut-card movement-card">
            <span class="report-shortcut-icon purple">
                <i class="bi bi-arrow-left-right"></i>
            </span>
            <div class="report-card-content">
                <h5>Stock Movement Report</h5>
                <p>Track incoming and outgoing stock movements across warehouses.</p>
                <span class="report-shortcut-link">View report <i class="bi bi-arrow-right"></i></span>
            </div>
            <i class="bi bi-arrow-left-right report-card-watermark"></i>
        </a>

    </div>

</div>

@endsection
