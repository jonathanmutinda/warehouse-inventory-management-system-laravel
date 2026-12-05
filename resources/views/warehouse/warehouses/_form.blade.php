@php
    $warehouse = $warehouse ?? null;
    $isActive = old('is_active', $warehouse?->is_active ?? true);
@endphp

<div class="master-fields-grid">

    <div class="master-field">
        <label for="code">Warehouse Code <span class="text-danger">*</span></label>
        <input type="text" name="code" id="code"
               value="{{ old('code', $warehouse?->code) }}"
               class="form-control @error('code') is-invalid @enderror"
               placeholder="e.g. WH-001" required>
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="name">Warehouse Name <span class="text-danger">*</span></label>
        <input type="text" name="name" id="name"
               value="{{ old('name', $warehouse?->name) }}"
               class="form-control @error('name') is-invalid @enderror"
               placeholder="Enter warehouse name" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="contact_person">Contact Person</label>
        <input type="text" name="contact_person" id="contact_person"
               value="{{ old('contact_person', $warehouse?->contact_person) }}"
               class="form-control @error('contact_person') is-invalid @enderror"
               placeholder="Enter contact person's name">
        @error('contact_person') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="phone">Phone Number</label>
        <input type="text" name="phone" id="phone"
               value="{{ old('phone', $warehouse?->phone) }}"
               class="form-control @error('phone') is-invalid @enderror"
               placeholder="Enter phone number">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="email">Email Address</label>
        <input type="email" name="email" id="email"
               value="{{ old('email', $warehouse?->email) }}"
               class="form-control @error('email') is-invalid @enderror"
               placeholder="warehouse@example.com">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="city">City</label>
        <input type="text" name="city" id="city"
               value="{{ old('city', $warehouse?->city) }}"
               class="form-control @error('city') is-invalid @enderror"
               placeholder="Enter city">
        @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field full-width">
        <label for="address">Address</label>
        <textarea name="address" id="address" rows="4"
                  class="form-control @error('address') is-invalid @enderror"
                  placeholder="Enter warehouse address">{{ old('address', $warehouse?->address) }}</textarea>
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <input type="hidden" name="is_active" value="0">

    <div class="master-active-setting full-width">
        <div>
            <strong>Warehouse Status</strong>
            <p>Active warehouses can be selected for stock operations.</p>
        </div>

        <label class="master-toggle">
            <input type="checkbox" name="is_active" id="is_active" value="1"
                   @checked((bool) $isActive)>
            <span class="master-toggle-slider"></span>
            <span class="master-toggle-label">Active</span>
        </label>

        @error('is_active') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>
</div>