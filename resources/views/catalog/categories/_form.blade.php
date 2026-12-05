@php
    $category = $category ?? null;
    $isActive = old('is_active', $category?->is_active ?? true);
@endphp

<div class="category-fields-grid">

    <div class="category-field">
        <label for="name">
            Category Name <span class="text-danger">*</span>
        </label>

        <input
            type="text"
            name="name"
            id="name"
            value="{{ old('name', $category?->name) }}"
            class="form-control @error('name') is-invalid @enderror"
            placeholder="e.g. Electronics"
            required
        >

        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="category-field">
        <label for="slug">Category Slug</label>

        <input
            type="text"
            name="slug"
            id="slug"
            value="{{ old('slug', $category?->slug) }}"
            class="form-control @error('slug') is-invalid @enderror"
            placeholder="e.g. electronics"
        >

        <small>Leave blank to generate the slug automatically.</small>

        @error('slug')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="category-field full-width">
        <label for="description">Description</label>

        <textarea
            name="description"
            id="description"
            rows="5"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Describe what products belong to this category..."
        >{{ old('description', $category?->description) }}</textarea>

        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <input type="hidden" name="is_active" value="0">

    <div class="category-active-setting full-width">
        <div>
            <strong>Category Status</strong>
            <p>Active categories can be used when organising products.</p>
        </div>

        <label class="category-toggle">
            <input
                type="checkbox"
                name="is_active"
                id="is_active"
                value="1"
                @checked((bool) $isActive)
            >
            <span class="category-toggle-slider"></span>
            <span class="category-toggle-label">Active</span>
        </label>

        @error('is_active')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>
</div>