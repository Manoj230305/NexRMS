@extends('layouts.user')

@section('title', 'Create Customer Account — NexRent')
@section('meta_description', 'Create a NexRent customer account to send rental booking requests directly to the property owner.')
@section('robots', 'noindex, nofollow')
@section('canonical', route('register'))
@section('page', 'register')

@push('styles')
  <link rel="stylesheet" href="{{ asset('user/css/properties.css') }}">
@endpush

@section('content')
<section class="auth-section">
  <div class="container">
    <div class="auth-card">
      <div class="auth-visual">
        <img src="{{ asset('user/assets/images/prop-house-1.jpg') }}" alt="Family home exterior">
        <div class="auth-visual-overlay"></div>
        <div class="auth-visual-content">
          <h2>Create Your Account</h2>
          <p>Register in seconds to submit your booking request. Your selected property will remain ready for you right after sign-up.</p>
        </div>
      </div>

      <div class="auth-form-panel">
        <div class="auth-tabs">
          <a href="{{ route('login', $propertyId ? ['propertyId' => $propertyId] : []) }}" class="auth-tab">Login</a>
          <a href="{{ route('register', $propertyId ? ['propertyId' => $propertyId] : []) }}" class="auth-tab active">Register</a>
        </div>

        @if($pendingProperty)
          <div class="alert alert-info">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <div>
              <strong>Continuing booking for: {{ $pendingProperty->name }}</strong>
              <div>{{ $pendingProperty->location }} &bull; ₹{{ number_format($pendingProperty->monthly_rent, 0) }}/month</div>
            </div>
          </div>
        @endif

        @if($errors->any())
          <div class="alert alert-error">
            <div>{{ $errors->first() }}</div>
          </div>
        @endif

        <form method="POST" action="{{ route('register.submit') }}" id="register-form" novalidate>
          @csrf
          @if($propertyId)
            <input type="hidden" name="property_id" value="{{ $propertyId }}">
          @endif

          <div class="form-group">
            <label for="reg-name" class="form-label">Full Name <span class="required">*</span></label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input type="text" id="reg-name" name="name" value="{{ old('name') }}" class="form-control has-icon @error('name') is-invalid @enderror" placeholder="Enter your full name" required>
            </div>
            @error('name')
              <span class="field-error">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label for="reg-email" class="form-label">Email Address <span class="required">*</span></label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <input type="email" id="reg-email" name="email" value="{{ old('email') }}" class="form-control has-icon @error('email') is-invalid @enderror" placeholder="you@example.com" required>
            </div>
            @error('email')
              <span class="field-error">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label for="reg-mobile" class="form-label">Mobile Number <span class="required">*</span></label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <input type="tel" id="reg-mobile" name="mobile" value="{{ old('mobile') }}" class="form-control has-icon @error('mobile') is-invalid @enderror" placeholder="10-digit mobile number" required>
            </div>
            @error('mobile')
              <span class="field-error">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label for="reg-password" class="form-label">Password <span class="required">*</span></label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input type="password" id="reg-password" name="password" class="form-control has-icon has-toggle @error('password') is-invalid @enderror" placeholder="Min. 8 chars" required>
                <button type="button" class="password-toggle-btn" data-toggle-password="reg-password" aria-label="Show password">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </div>
              @error('password')
                <span class="field-error">{{ $message }}</span>
              @enderror
            </div>

            <div class="form-group">
              <label for="reg-confirm-password" class="form-label">Confirm Password <span class="required">*</span></label>
              <div class="input-wrapper">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input type="password" id="reg-confirm-password" name="password_confirmation" class="form-control has-icon has-toggle" placeholder="Repeat password" required>
                <button type="button" class="password-toggle-btn" data-toggle-password="reg-confirm-password" aria-label="Show confirm password">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-lg btn-block">Register</button>
        </form>

        <div class="auth-footer-switch">
          Already have an account?
          <a href="{{ route('login', $propertyId ? ['propertyId' => $propertyId] : []) }}" class="text-link">Login</a>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
