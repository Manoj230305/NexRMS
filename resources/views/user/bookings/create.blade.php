@extends('layouts.user')

@section('title', 'Booking Request — NexRent')
@section('robots', 'noindex, nofollow')
@section('page', 'booking')

@push('styles')
  <link rel="stylesheet" href="{{ asset('user/css/properties.css') }}">
@endpush

@section('content')
<div class="breadcrumb-bar">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('home') }}">Home</a>
      <span>/</span>
      <a href="{{ route('properties.index') }}">Properties</a>
      <span>/</span>
      <span class="current">Booking Request</span>
    </nav>
  </div>
</div>

<section class="booking-section">
  <div class="container">
    @if(! $property)
      <div class="empty-state">
        <h3>No Property Selected</h3>
        <p>Please browse our available rental listings and choose a property before submitting a booking request.</p>
        <a href="{{ route('properties.index') }}" class="btn btn-primary">Explore Properties</a>
      </div>
    @elseif(! $property->isAvailable())
      <div class="empty-state">
        <h3>Property Currently Unavailable</h3>
        <p><strong>{{ $property->name }}</strong> is currently leased and not accepting new booking requests.</p>
        <a href="{{ route('properties.index') }}" class="btn btn-primary">Browse Available Properties</a>
      </div>
    @else
      <div class="booking-layout">
        <div class="booking-form-card">
          <div class="booking-form-header">
            <h1>Rental Booking Request</h1>
            <p>Complete the form below to send your rental request directly to the property owner for review and approval.</p>
          </div>

          <div class="alert alert-info">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <span>No online payment is required at this step. Your request is subject to owner approval.</span>
          </div>

          @if($errors->any())
            <div class="alert alert-error">
              <div>{{ $errors->first() }}</div>
            </div>
          @endif

          <form method="POST" action="{{ route('booking.store', $property) }}" id="booking-form" novalidate>
            @csrf

            <div class="form-group">
              <label for="booking-property-name" class="form-label">Selected Property</label>
              <input type="text" id="booking-property-name" class="form-control" value="{{ $property->name }} — {{ $property->location }}" readonly>
            </div>

            <div class="form-group">
              <label for="booking-customer-name" class="form-label">Customer Name <span class="required">*</span></label>
              <input type="text" id="booking-customer-name" name="customer_name" value="{{ old('customer_name', $user?->name) }}" class="form-control @error('customer_name') is-invalid @enderror" placeholder="Enter your full name" required>
              @error('customer_name')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-row-2">
              <div class="form-group">
                <label for="booking-email" class="form-label">Email Address <span class="required">*</span></label>
                <input type="email" id="booking-email" name="email" value="{{ old('email', $user?->email) }}" class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com" required>
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
              </div>

              <div class="form-group">
                <label for="booking-mobile" class="form-label">Mobile Number <span class="required">*</span></label>
                <input type="tel" id="booking-mobile" name="mobile" value="{{ old('mobile', $user?->mobile) }}" class="form-control @error('mobile') is-invalid @enderror" placeholder="10-digit mobile number" required>
                @error('mobile')<span class="field-error">{{ $message }}</span>@enderror
              </div>
            </div>

            <div class="form-row-2">
              <div class="form-group">
                <label for="booking-move-in" class="form-label">Expected Move-in Date <span class="required">*</span></label>
                <input type="date" id="booking-move-in" name="move_in_date" value="{{ old('move_in_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" class="form-control @error('move_in_date') is-invalid @enderror" required>
                @error('move_in_date')<span class="field-error">{{ $message }}</span>@enderror
              </div>

              <div class="form-group">
                <label for="booking-duration" class="form-label">Preferred Rental Duration <span class="required">*</span></label>
                <select id="booking-duration" name="rental_duration" class="form-control @error('rental_duration') is-invalid @enderror" required>
                  <option value="">Select duration</option>
                  @foreach($durations as $dur)
                    <option value="{{ $dur }}" @selected(old('rental_duration') === $dur)>{{ $dur }}</option>
                  @endforeach
                </select>
                @error('rental_duration')<span class="field-error">{{ $message }}</span>@enderror
              </div>
            </div>

            <div class="form-group">
              <label for="booking-message" class="form-label">Additional Message <span style="color:var(--text-muted);font-weight:400;">(Optional)</span></label>
              <textarea id="booking-message" name="message" class="form-control" placeholder="Share number of occupants, preferred viewing time, or any questions for the owner...">{{ old('message') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block">
              Submit Booking Request
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </button>
          </form>
        </div>

        <aside class="booking-summary-card">
          <img src="{{ $property->primary_image_url }}" alt="{{ $property->name }}">
          <div class="booking-summary-body">
            <span class="availability-badge badge-available" style="position:static;display:inline-block;margin-bottom:10px;">Available</span>
            <h2 style="font-size:1.25rem;font-weight:800;margin-bottom:4px;">{{ $property->name }}</h2>
            <p style="font-size:0.88rem;color:var(--text-muted);margin-bottom:12px;">{{ $property->location }}</p>
            <div class="property-price" style="margin-bottom:0;">₹{{ number_format($property->monthly_rent, 0) }} <span>/ month</span></div>
            <div class="summary-meta-list">
              <div class="summary-meta-row"><span>Property Type</span><strong>{{ $property->type }}</strong></div>
              <div class="summary-meta-row">
                <span>Configuration</span>
                <strong>
                  @if($property->type === 'Shops')
                    {{ $property->area_sqft ? $property->area_sqft . ' sq.ft' : 'Commercial Space' }}@if($property->bathrooms > 0) &bull; {{ $property->bathrooms }} Bath @endif
                  @else
                    {{ $property->bedrooms }} Bed &bull; {{ $property->bathrooms }} Bath
                  @endif
                </strong>
              </div>
              <div class="summary-meta-row"><span>Security Deposit</span><strong>₹{{ number_format($property->security_deposit, 0) }}</strong></div>
              @if($property->furnishing)
                <div class="summary-meta-row"><span>Furnishing</span><strong>{{ \Illuminate\Support\Str::before($property->furnishing, '(') }}</strong></div>
              @endif
            </div>
          </div>
        </aside>
      </div>
    @endif
  </div>
</section>
@endsection
