@php
    $supplier = $supplier ?? null;
    $isActive = old('is_active', $supplier?->is_active ?? true);
@endphp

<div class="master-fields-grid">

    <div class="master-field">
        <label for="name">Supplier Name <span class="text-danger">*</span></label>
        <input type="text" name="name" id="name"
               value="{{ old('name', $supplier?->name) }}"
               class="form-control @error('name') is-invalid @enderror"
               placeholder="Enter supplier name" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="company_name">Company Name</label>
        <input type="text" name="company_name" id="company_name"
               value="{{ old('company_name', $supplier?->company_name) }}"
               class="form-control @error('company_name') is-invalid @enderror"
               placeholder="Enter company name">
        @error('company_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="email">Email Address</label>
        <input type="email" name="email" id="email"
               value="{{ old('email', $supplier?->email) }}"
               class="form-control @error('email') is-invalid @enderror"
               placeholder="supplier@example.com">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="phone">Phone Number</label>
        <input type="text" name="phone" id="phone"
               value="{{ old('phone', $supplier?->phone) }}"
               class="form-control @error('phone') is-invalid @enderror"
               placeholder="Enter phone number">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field full-width">
        <label for="address">Address</label>
        <textarea name="address" id="address" rows="4"
                  class="form-control @error('address') is-invalid @enderror"
                  placeholder="Enter supplier address">{{ old('address', $supplier?->address) }}</textarea>
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="tax_number">Tax Number</label>
        <input type="text" name="tax_number" id="tax_number"
               value="{{ old('tax_number', $supplier?->tax_number) }}"
               class="form-control @error('tax_number') is-invalid @enderror"
               placeholder="Enter tax number">
        @error('tax_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="opening_balance">Opening Balance</label>
        <input type="number" name="opening_balance" id="opening_balance"
               value="{{ old('opening_balance', $supplier?->opening_balance) }}"
               class="form-control @error('opening_balance') is-invalid @enderror"
               step="0.01" min="0" placeholder="0.00">
        @error('opening_balance') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="master-field">
        <label for="current_balance">Current Balance</label>
        <input type="number" name="current_balance" id="current_balance"
               value="{{ old('current_balance', $supplier?->current_balance) }}"
               class="form-control @error('current_balance') is-invalid @enderror"
               step="0.01" min="0" placeholder="0.00">
        @error('current_balance') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <input type="hidden" name="is_active" value="0">

    <div class="master-active-setting full-width">
        <div>
            <strong>Supplier Status</strong>
            <p>Active suppliers can be selected when creating purchase orders.</p>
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