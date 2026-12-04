@extends('layouts.admin')

@php
  $isEdit = (bool) $tenant;
  $bookingPropId = $prefillBooking?->property_id;
@endphp

@section('title', ($isEdit ? 'Edit Tenant' : 'Add Tenant') . ' — NexRent Admin Portal')
@section('page', 'tenants')
@section('page_title', $isEdit ? 'Edit Tenant' : 'Add Tenant')
@section('breadcrumb', 'NexRent / Tenant Management / ' . ($isEdit ? 'Edit' : 'Add'))

@section('content')
<div class="page-header">
  <div>
    <h2>{{ $isEdit ? 'Edit Tenant: ' . $tenant->name : 'Add New Tenant' }}</h2>
    <p>{{ $isEdit ? 'Update tenant contact details, assigned property, and rental start date.' : 'Assign an available property and set the rental start date.' }}</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('admin.tenants.index') }}" class="btn btn-secondary">Back to Tenants</a>
  </div>
</div>

@if(! $isEdit && $eligibleProperties->isEmpty())
  <div class="demo-notice" style="background:var(--status-pending-bg);border-color:var(--status-pending-border);color:var(--status-pending-text);margin-bottom:20px;">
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

  <div class="form-workspace-grid">
    <!-- Left Column: Tenant Contact & Address -->
    <div class="form-workspace-col">
      <section class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Tenant Information</h3>
            <p class="card-subtitle">Personal contact details and permanent residence</p>
          </div>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label for="tenantName" class="form-label">Full Name <span class="required-star">*</span></label>
              <input type="text" id="tenantName" name="name" value="{{ old('name', $tenant?->name ?? $prefillBooking?->customer_name) }}" class="form-control @error('name') is-invalid @enderror" placeholder="Enter Full Name" required />
              @error('name')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="tenantMobile" class="form-label">Mobile Number</label>
              <input type="tel" id="tenantMobile" name="mobile" value="{{ old('mobile', $tenant?->mobile ?? $prefillBooking?->mobile) }}" class="form-control @error('mobile') is-invalid @enderror" placeholder="10-digit mobile number (optional)" />
              @error('mobile')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group full-width">
              <label for="tenantEmail" class="form-label">Email Address</label>
              <input type="email" id="tenantEmail" name="email" value="{{ old('email', $tenant?->email ?? $prefillBooking?->email) }}" class="form-control @error('email') is-invalid @enderror" placeholder="Enter Mail ID (optional)" />
              @error('email')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group full-width">
              <label for="tenantAddress" class="form-label">Permanent Address</label>
              <textarea id="tenantAddress" name="address" class="form-control @error('address') is-invalid @enderror" placeholder="Door No., Street, Locality, City &amp; PIN (optional)" style="min-height:90px;">{{ old('address', $tenant?->address) }}</textarea>
              @error('address')<div class="form-error">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- Right Column: Property Assignment & Rent Terms -->
    <div class="form-workspace-col">
      <section class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Property &amp; Rent Terms</h3>
            <p class="card-subtitle">Unit assignment and monthly billing details</p>
          </div>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group full-width">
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
              <div class="form-hint">Only properties marked Available can be assigned.</div>
              @error('property_id')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="tenantRent" class="form-label">Monthly Rent (₹) <span class="required-star">*</span></label>
              <input type="number" id="tenantRent" name="monthly_rent" value="{{ old('monthly_rent', $tenant?->monthly_rent ?? $prefillBooking?->property?->monthly_rent) }}" class="form-control @error('monthly_rent') is-invalid @enderror" min="500" step="100" placeholder="Auto-filled" required />
              @error('monthly_rent')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="tenantDeposit" class="form-label">Security Deposit (₹) <span class="required-star">*</span></label>
              <input type="number" id="tenantDeposit" name="security_deposit" value="{{ old('security_deposit', $tenant?->security_deposit ?? $prefillBooking?->property?->security_deposit) }}" class="form-control @error('security_deposit') is-invalid @enderror" min="0" step="500" placeholder="Auto-filled" required />
              @error('security_deposit')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="tenantStartDate" class="form-label">Rental Start Date</label>
              <input type="date" id="tenantStartDate" name="start_date" value="{{ old('start_date', $tenant?->start_date?->toDateString() ?? $prefillBooking?->move_in_date?->toDateString()) }}" class="form-control @error('start_date') is-invalid @enderror" />
              @error('start_date')<div class="form-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
              <label for="tenantEndDate" class="form-label">Rental End Date</label>
              <input type="date" id="tenantEndDate" name="end_date" value="{{ old('end_date', $tenant?->end_date?->toDateString()) }}" class="form-control @error('end_date') is-invalid @enderror" />
              @error('end_date')<div class="form-error">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>

  <div class="form-footer-bar">
    <span class="form-footer-note">Saving assigns the property as Rented and creates the initial monthly rent record.</span>
    <div class="form-footer-actions">
      <a href="{{ route('admin.tenants.index') }}" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary" @disabled(! $isEdit && $eligibleProperties->isEmpty())>
        {{ $isEdit ? 'Update Tenant' : 'Save Tenant' }}
      </button>
    </div>
  </div>
</form>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const propSelect = document.getElementById('tenantProperty');
    const rentInput = document.getElementById('tenantRent');
    const depositInput = document.getElementById('tenantDeposit');

    if (propSelect) {
      propSelect.addEventListener('change', function () {
        const opt = propSelect.options[propSelect.selectedIndex];
        if (opt && opt.dataset.rent) {
          rentInput.value = opt.dataset.rent;
          depositInput.value = opt.dataset.deposit;
        }
      });
    }
  });
</script>
@endpush
