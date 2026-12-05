@extends('layouts.app')

@section('title', 'Create Category - ' . config('app.name'))

@section('content')
<div class="category-page">

    <div class="category-heading">
        <div>
            <span class="category-eyebrow">PRODUCT CATALOG</span>
            <h1>Create Category</h1>
            <p>Add a new category to organise your products.</p>
        </div>

        <a href="{{ route('categories.index') }}" class="category-back-btn">
            ← Back to Categories
        </a>
    </div>

    <form method="POST" action="{{ route('categories.store') }}">
        @csrf

        <div class="category-form-card">
            <div class="category-form-header">
                <div>
                    <h5>Category Information</h5>
                    <p>Enter the details for this category.</p>
                </div>
                <span class="category-form-icon">+</span>
            </div>

            <div class="category-form-body">
                @include('catalog.categories._form')
            </div>

            <div class="category-form-footer">
                <a href="{{ route('categories.index') }}" class="category-cancel-btn">
                    Cancel
                </a>

                <button type="submit" class="category-primary-btn">
                    Save Category
                </button>
            </div>
        </div>
    </form>
</div>
@endsection