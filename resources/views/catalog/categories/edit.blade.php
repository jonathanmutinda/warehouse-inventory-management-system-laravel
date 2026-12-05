@extends('layouts.app')

@section('title', 'Edit Category - ' . config('app.name'))

@section('content')
<div class="category-page">

    <div class="category-heading">
        <div>
            <span class="category-eyebrow">PRODUCT CATALOG</span>
            <h1>Edit Category</h1>
            <p>Update the details and status of this category.</p>
        </div>

        <a href="{{ route('categories.index') }}" class="category-back-btn">
            ← Back to Categories
        </a>
    </div>

    <form method="POST" action="{{ route('categories.update', $category) }}">
        @csrf
        @method('PUT')

        <div class="category-form-card">
            <div class="category-form-header">
                <div>
                    <h5>Update Category Information</h5>
                    <p>Editing: {{ $category->name }}</p>
                </div>
                <span class="category-form-icon edit-icon">✎</span>
            </div>

            <div class="category-form-body">
                @include('catalog.categories._form', ['category' => $category])
            </div>

            <div class="category-form-footer">
                <a href="{{ route('categories.index') }}" class="category-cancel-btn">
                    Cancel
                </a>

                <button type="submit" class="category-primary-btn">
                    Update Category
                </button>
            </div>
        </div>
    </form>
</div>
@endsection