@extends('layouts.app')

@section('title', 'Categories - ' . config('app.name'))

@section('content')
<div class="category-page">

    <div class="category-heading">
        <div>
            <span class="category-eyebrow">PRODUCT CATALOG</span>
            <h1>Categories</h1>
            <p>Organise and manage your product categories.</p>
        </div>

        @can('permission', 'categories.create')
            <a href="{{ route('categories.create') }}" class="category-primary-btn">
                <span>+</span> Add Category
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @php
        $totalCategories = $categories->total();
        $activeCategories = \App\Models\Category::where('is_active', true)->count();
        $inactiveCategories = \App\Models\Category::where('is_active', false)->count();
    @endphp

    <div class="category-summary-grid">
        <div class="category-summary-card category-total">
            <div class="category-summary-icon">C</div>
            <div>
                <span>Total Categories</span>
                <h3>{{ number_format($totalCategories) }}</h3>
                <small>All registered categories</small>
            </div>
        </div>

        <div class="category-summary-card category-active">
            <div class="category-summary-icon">✓</div>
            <div>
                <span>Active Categories</span>
                <h3>{{ number_format($activeCategories) }}</h3>
                <small>Currently available categories</small>
            </div>
        </div>

        <div class="category-summary-card category-inactive">
            <div class="category-summary-icon">!</div>
            <div>
                <span>Inactive Categories</span>
                <h3>{{ number_format($inactiveCategories) }}</h3>
                <small>Currently disabled categories</small>
            </div>
        </div>
    </div>

    <div class="category-table-card">
        <div class="category-table-header">
            <div>
                <h5>Category List</h5>
                <p>View and manage your registered categories</p>
            </div>
            <span class="category-count">{{ $totalCategories }} categories</span>
        </div>

        <div class="table-responsive">
            <table class="table category-modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Category Name</th>
                        <th>Slug</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="category-row-number">
                                {{ $categories->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <div class="category-name-cell">
                                    <span class="category-name-icon">C</span>
                                    <strong>{{ $category->name }}</strong>
                                </div>
                            </td>

                            <td>
                                <code class="category-slug">{{ $category->slug }}</code>
                            </td>

                            <td class="category-description">
                                {{ $category->description ?: '—' }}
                            </td>

                            <td>
                                @if ($category->is_active)
                                    <span class="category-status active">Active</span>
                                @else
                                    <span class="category-status inactive">Inactive</span>
                                @endif
                            </td>

                            <td class="category-date">
                                {{ $category->created_at?->format('M d, Y') ?? '—' }}
                            </td>

                            <td>
                                <div class="category-actions">
                                    @can('permission', 'categories.view')
                                        <a href="{{ route('categories.show', $category) }}"
                                           class="category-action-btn view">
                                            View
                                        </a>
                                    @endcan

                                    @can('permission', 'categories.update')
                                        <a href="{{ route('categories.edit', $category) }}"
                                           class="category-action-btn edit">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('permission', 'categories.delete')
                                        <form method="POST"
                                              action="{{ route('categories.destroy', $category) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this category?');">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="category-action-btn delete">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="category-empty">
                                <div class="category-empty-icon">C</div>
                                <h6>No categories found</h6>
                                <p>Start by adding your first product category.</p>
                                @can('permission', 'categories.create')
                                    <a href="{{ route('categories.create') }}" class="category-primary-btn">
                                        Add Category
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="category-pagination">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection