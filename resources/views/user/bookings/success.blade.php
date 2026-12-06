@extends('layouts.user')

@section('title', 'Booking Request Submitted — NexRent')
@section('robots', 'noindex, nofollow')
@section('page', 'booking-success')

@push('styles')
  <link rel="stylesheet" href="{{ asset('user/css/properties.css') }}">
@endpush

@section('content')
<section class="success-section">
  <div class="container">
    <div class="success-card">
      <div class="success-icon-circle">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      </div>

      <h1>Booking Request Submitted!</h1>
      <p class="success-lead">
        Thank you, <strong>{{ $booking->customer_name }}</strong>. Your rental booking request has been recorded for owner review.
      </p>

      <div class="ref-number-box">
        <span>Booking Reference Number</span>
        <strong>{{ $booking->reference_no }}</strong>
      </div>

      <div class="approval-notice">
        Important: This booking request is subject to property owner approval. No payment has been processed.
      </div>

      <div class="success-details-grid">
        <div class="success-detail-item"><span>Selected Property</span><strong>{{ $booking->property?->name }}</strong></div>
        <div class="success-detail-item"><span>Location</span><strong>{{ $booking->property?->location }}</strong></div>
        <div class="success-detail-item"><span>Monthly Rent</span><strong>₹{{ number_format($booking->property?->monthly_rent ?? 0, 0) }} / month</strong></div>
        <div class="success-detail-item"><span>Security Deposit</span><strong>₹{{ number_format($booking->property?->security_deposit ?? 0, 0) }}</strong></div>
        <div class="success-detail-item"><span>Applicant Email</span><strong>{{ $booking->email }}</strong></div>
        <div class="success-detail-item"><span>Mobile Number</span><strong>{{ $booking->mobile }}</strong></div>
        <div class="success-detail-item"><span>Expected Move-in Date</span><strong>{{ $booking->move_in_date?->format('d M Y') }}</strong></div>
        <div class="success-detail-item"><span>Preferred Duration</span><strong>{{ $booking->rental_duration }}</strong></div>
      </div>

      @if($booking->message)
        <div class="alert alert-info" style="text-align:left;margin-bottom:24px;">
          <div><strong>Your Note:</strong> {{ $booking->message }}</div>
        </div>
      @endif

      <div class="success-actions">
        <a href="{{ route('properties.index') }}" class="btn btn-primary btn-lg">Back to Properties</a>
        <a href="{{ route('home') }}" class="btn btn-outline btn-lg">Return to Home</a>
      </div>
    </div>
  </div>
</section>
@endsection
