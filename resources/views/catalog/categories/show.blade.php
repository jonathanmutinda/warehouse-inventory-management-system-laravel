@extends('layouts.app')

@section('title', 'Category Details - ' . config('app.name'))

@section('content')
<div class="category-page">

    <div class="category-heading">
        <div>
            <span class="category-eyebrow">PRODUCT CATALOG</span>
            <h1>Category Details</h1>
            <p>Review the information for this product category.</p>
        </div>

        <div class="category-heading-actions">
            <a href="{{ route('categories.index') }}" class="category-back-btn">
                ← Back
            </a>

            @can('permission', 'categories.update')
                <a href="{{ route('categories.edit', $category) }}" class="category-primary-btn">
                    Edit Category
                </a>
            @endcan
        </div>
    </div>

    <div class="category-detail-card">
        <div class="category-detail-banner">
            <div class="category-detail-symbol">C</div>
            <div>
                <span>PRODUCT CATEGORY</span>
                <h2>{{ $category->name }}</h2>
                <p>{{ $category->slug }}</p>
            </div>

            <div class="category-detail-status">
                @if ($category->is_active)
                    <span class="category-status active">Active</span>
                @else
                    <span class="category-status inactive">Inactive</span>
                @endif
            </div>
        </div>

        <div class="category-detail-body">
            <div class="category-detail-section-title">
                <h5>Category Information</h5>
                <p>Basic details and record timestamps.</p>
            </div>

            <div class="category-detail-grid">
                <div class="category-detail-item">
                    <span>Category Name</span>
                    <strong>{{ $category->name }}</strong>
                </div>

                <div class="category-detail-item">
                    <span>Slug</span>
                    <strong>{{ $category->slug ?: '—' }}</strong>
                </div>

                <div class="category-detail-item full-width">
                    <span>Description</span>
                    <strong class="category-detail-description">
                        {{ $category->description ?: 'No description provided.' }}
                    </strong>
                </div>

                <div class="category-detail-item">
                    <span>Created At</span>
                    <strong>{{ $category->created_at?->format('M d, Y h:i A') ?? '—' }}</strong>
                </div>

                <div class="category-detail-item">
                    <span>Last Updated</span>
                    <strong>{{ $category->updated_at?->format('M d, Y h:i A') ?? '—' }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection