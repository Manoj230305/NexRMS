@extends('layouts.admin')

@php
  $isEdit = (bool) $tenant;
  $bookingPropId = $prefillBooking?->property_id;
@endphp

@section('title', ($isEdit ? 'Edit Tenant' : 'Add Tenant') . ' — RentNest Admin Portal')
@section('page', 'tenants')
@section('page_title', $isEdit ? 'Edit Tenant' : 'Add Tenant')
@section('breadcrumb', 'RentNest / Tenant Management / ' . ($isEdit ? 'Edit' : 'Add'))

@section('content')
<div class="page-header">
  <div>
    <h2>{{ $isEdit ? 'Edit Tenant: ' . $tenant->name : 'Add New Tenant' }}</h2>
    <p>{{ $isEdit ? 'Update tenant contact details, assigned property, and agreement terms.' : 'Assign an available property and configure rental agreement terms.' }}</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('admin.tenants.index') }}" class="btn btn-secondary">Back to Tenants</a>
  </div>
</div>

<section class="card form-card">
  <div class="card-body">
    @if(! $isEdit && $eligibleProperties->isEmpty())
      <div class="demo-notice" style="background:var(--status-pending-bg);border-color:var(--status-pending-border);color:var(--status-pending-text);">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--status-pending-text);">
          <circle cx="12" cy="12" r="10" /><line x1="12" y1="8" x2="12" y2="12" /><line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
        <div>
          <strong>No Available Properties:</strong> All properties are currently marked Rented. Add a new property or end an active tenancy before assigning a new tenant.
        </div>
      </div>
    @endif

    <form
      method="POST"
      action="{{ $isEdit ? route('admin.tenants.update', $tenant) : route('admin.tenants.store') }}"
      id="tenantForm"
      novalidate
    >
      @csrf
      @if($isEdit)
        @method('PUT')
      @endif
      @if($prefillBooking)
        <input type="hidden" name="booking_request_id" value="{{ $prefillBooking->id }}" />
      @endif

      <div class="form-grid">
        <div class="form-group">
          <label for="tenantName" class="form-label">Full Name <span class="required-star">*</span></label>
          <input type="text" id="tenantName" name="name" value="{{ old('name', $tenant?->name ?? $prefillBooking?->customer_name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Karthik Subramanian" required />
          @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="tenantEmail" class="form-label">Email Address <span class="required-star">*</span></label>
          <input type="email" id="tenantEmail" name="email" value="{{ old('email', $tenant?->email ?? $prefillBooking?->email) }}" class="form-control @error('email') is-invalid @enderror" placeholder="e.g. karthik@example.com" required />
          @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="tenantMobile" class="form-label">Mobile Number <span class="required-star">*</span></label>
          <input type="tel" id="tenantMobile" name="mobile" value="{{ old('mobile', $tenant?->mobile ?? $prefillBooking?->mobile) }}" class="form-control @error('mobile') is-invalid @enderror" placeholder="10-digit mobile number" required />
          @error('mobile')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="tenantProperty" class="form-label">Assigned Property (Available Only) <span class="required-star">*</span></label>
          @php
            $selectedPropId = old('property_id', $tenant?->property_id ?? $bookingPropId);
          @endphp
          <select id="tenantProperty" name="property_id" class="form-control @error('property_id') is-invalid @enderror" @disabled($isEdit && $tenant->status === 'Vacated') required>
            <option value="">Select an available property...</option>
            @foreach($eligibleProperties as $prop)
              <option
                value="{{ $prop->id }}"
                data-rent="{{ (int) $prop->monthly_rent }}"
                data-deposit="{{ (int) $prop->security_deposit }}"
                @selected((string) $selectedPropId === (string) $prop->id)
              >
                {{ $prop->name }} — {{ $prop->location }} (₹{{ number_format($prop->monthly_rent, 0) }}/mo · {{ $tenant && $tenant->property_id === $prop->id ? 'Current' : 'Available' }})
              </option>
            @endforeach
          </select>
          <div class="form-hint">Only properties marked Available can be assigned to a new tenant.</div>
          @error('property_id')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group full-width">
          <label for="tenantAddress" class="form-label">Permanent Address <span class="required-star">*</span></label>
          <input type="text" id="tenantAddress" name="address" value="{{ old('address', $tenant?->address) }}" class="form-control @error('address') is-invalid @enderror" placeholder="Door No., Street, Locality, City &amp; PIN" required />
          @error('address')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="tenantRent" class="form-label">Monthly Rent (₹) <span class="required-star">*</span></label>
          <input type="number" id="tenantRent" name="monthly_rent" value="{{ old('monthly_rent', $tenant?->monthly_rent ?? $prefillBooking?->property?->monthly_rent) }}" class="form-control @error('monthly_rent') is-invalid @enderror" min="500" step="100" placeholder="Auto-filled from property" required />
          @error('monthly_rent')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="tenantDeposit" class="form-label">Security Deposit (₹) <span class="required-star">*</span></label>
          <input type="number" id="tenantDeposit" name="security_deposit" value="{{ old('security_deposit', $tenant?->security_deposit ?? $prefillBooking?->property?->security_deposit) }}" class="form-control @error('security_deposit') is-invalid @enderror" min="0" step="500" placeholder="Auto-filled from property" required />
          @error('security_deposit')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="tenantStartDate" class="form-label">Rental Start Date <span class="required-star">*</span></label>
          <input type="date" id="tenantStartDate" name="start_date" value="{{ old('start_date', $tenant?->start_date?->toDateString() ?? $prefillBooking?->move_in_date?->toDateString() ?? now()->toDateString()) }}" class="form-control @error('start_date') is-invalid @enderror" required />
          @error('start_date')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="tenantDuration" class="form-label">Agreement Duration <span class="required-star">*</span></label>
          @php $durVal = old('duration', $tenant?->duration ?? '11 Months'); @endphp
          <select id="tenantDuration" name="duration" class="form-control @error('duration') is-invalid @enderror" required>
            @foreach($durations as $dur)
              <option value="{{ $dur }}" @selected($durVal === $dur)>{{ $dur === 'Custom' ? 'Custom End Date' : $dur }}</option>
            @endforeach
          </select>
          @error('duration')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
          <label for="tenantEndDate" class="form-label">Agreement End Date</label>
          <input type="date" id="tenantEndDate" name="end_date" value="{{ old('end_date', $tenant?->end_date?->toDateString()) }}" class="form-control @error('end_date') is-invalid @enderror" />
          <div class="form-hint">Auto-calculated from start date and duration (editable if applicable).</div>
          @error('end_date')<div class="form-error">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="form-actions">
        <a href="{{ route('admin.tenants.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary" @disabled(! $isEdit && $eligibleProperties->isEmpty())>
          {{ $isEdit ? 'Update Tenant' : 'Save Tenant' }}
        </button>
      </div>
    </form>
  </div>
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const propSelect = document.getElementById('tenantProperty');
    const rentInput = document.getElementById('tenantRent');
    const depositInput = document.getElementById('tenantDeposit');
    const startInput = document.getElementById('tenantStartDate');
    const durSelect = document.getElementById('tenantDuration');
    const endInput = document.getElementById('tenantEndDate');

    function calcEndDate(startStr, durLabel) {
      if (!startStr) return '';
      const match = String(durLabel).match(/(\d+)\s*Month/i);
      if (!match) return '';
      const months = parseInt(match[1], 10);
      const [y, m, d] = startStr.split('-').map(Number);
      if (!y || !m || !d) return '';
      const dt = new Date(y, m - 1 + months, d);
      dt.setDate(dt.getDate() - 1);
      return dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0') + '-' + String(dt.getDate()).padStart(2, '0');
    }

    if (propSelect) {
      propSelect.addEventListener('change', function () {
        const opt = propSelect.options[propSelect.selectedIndex];
        if (opt && opt.dataset.rent) {
          rentInput.value = opt.dataset.rent;
          depositInput.value = opt.dataset.deposit;
        }
      });
    }

    function syncEndDate() {
      if (!durSelect || durSelect.value === 'Custom') return;
      const computed = calcEndDate(startInput.value, durSelect.value);
      if (computed) endInput.value = computed;
    }

    if (startInput && durSelect && endInput) {
      if (!endInput.value) syncEndDate();
      startInput.addEventListener('change', syncEndDate);
      durSelect.addEventListener('change', syncEndDate);
    }
  });
</script>
@endpush
