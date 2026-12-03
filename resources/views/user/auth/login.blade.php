@extends('layouts.user')

@section('title', 'Login — RentNest')
@section('page', 'login')

@push('styles')
  <link rel="stylesheet" href="{{ asset('user/css/properties.css') }}">
@endpush

@section('content')
<section class="auth-section">
  <div class="container">
    <div class="auth-card">
      <div class="auth-visual">
        <img src="{{ asset('user/assets/images/prop-apartment-1.jpg') }}" alt="Modern rental residence">
        <div class="auth-visual-overlay"></div>
        <div class="auth-visual-content">
          <h2>Welcome Back!</h2>
          <p>Log in to submit your rental booking request directly to the property owner. Browsing listings never requires an account.</p>
        </div>
      </div>

      <div class="auth-form-panel">
        <div class="auth-tabs">
          <a href="{{ route('login', $propertyId ? ['propertyId' => $propertyId] : []) }}" class="auth-tab active">Login</a>
          <a href="{{ route('register', $propertyId ? ['propertyId' => $propertyId] : []) }}" class="auth-tab">Register</a>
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

        <div class="demo-note-box">
          <span><strong>Customer Account:</strong> Demo: <code>demo@nexrms.in</code> / <code>password123</code></span>
          <button type="button" id="fill-demo-btn" class="text-link">Use Demo Account</button>
        </div>

        @if($errors->any())
          <div class="alert alert-error">
            <div>{{ $errors->first() }}</div>
          </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" id="login-form" novalidate>
          @csrf
          @if($propertyId)
            <input type="hidden" name="property_id" value="{{ $propertyId }}">
          @endif

          <div class="form-group">
            <label for="login-email" class="form-label">Email Address <span class="required">*</span></label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <input type="email" id="login-email" name="email" value="{{ old('email') }}" class="form-control has-icon @error('email') is-invalid @enderror" placeholder="you@example.com" required>
            </div>
            @error('email')
              <span class="field-error">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label for="login-password" class="form-label">Password <span class="required">*</span></label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input type="password" id="login-password" name="password" class="form-control has-icon has-toggle @error('password') is-invalid @enderror" placeholder="Enter your password" required>
              <button type="button" class="password-toggle-btn" data-toggle-password="login-password" aria-label="Show password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            @error('password')
              <span class="field-error">{{ $message }}</span>
            @enderror
          </div>

          <div class="auth-meta-row">
            <span style="color:var(--text-muted);font-size:0.82rem;">Are you the property owner? <a href="{{ route('admin.login') }}" class="text-link">Owner Login</a></span>
          </div>

          <button type="submit" class="btn btn-primary btn-lg btn-block">Login</button>
        </form>

        <div class="auth-footer-switch">
          Don't have an account?
          <a href="{{ route('register', $propertyId ? ['propertyId' => $propertyId] : []) }}" class="text-link">Register</a>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const fillBtn = document.getElementById('fill-demo-btn');
    if (fillBtn) {
      fillBtn.addEventListener('click', function () {
        document.getElementById('login-email').value = 'demo@nexrms.in';
        document.getElementById('login-password').value = 'password123';
      });
    }
  });
</script>
@endpush
