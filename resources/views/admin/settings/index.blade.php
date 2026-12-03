@extends('layouts.admin')

@section('title', 'Settings — RentNest Admin Portal')
@section('page', 'settings')
@section('page_title', 'Settings')
@section('breadcrumb', 'RentNest / Settings')

@section('content')
@php
  $parts = preg_split('/\s+/', trim($owner->name));
  $initials = count($parts) === 1
      ? strtoupper(substr($parts[0], 0, 2))
      : strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
@endphp

<div class="page-header">
  <div>
    <h2>Owner Settings</h2>
    <p>Manage your owner profile information, account password, and session controls.</p>
  </div>
  <div class="page-actions">
    <form method="POST" action="{{ route('admin.logout') }}">
      @csrf
      <button type="submit" class="btn btn-danger">Logout</button>
    </form>
  </div>
</div>

<section class="settings-grid">
  <!-- Owner Profile Form -->
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Owner Profile Information</h3>
        <p class="card-subtitle">Displayed in the admin topbar and user portal contact details</p>
      </div>
    </div>
    <div class="card-body">
      <div class="settings-profile-banner">
        <span class="avatar-circle avatar-lg">{{ $initials }}</span>
        <div>
          <div class="font-bold" style="font-size:1.05rem;">{{ $owner->name }}</div>
          <div class="text-muted" style="font-size:0.84rem;">{{ $owner->email }}</div>
        </div>
      </div>

      <form method="POST" action="{{ route('admin.settings.profile') }}" novalidate>
        @csrf
        @method('PUT')
        <div class="form-group" style="margin-bottom:16px;">
          <label for="ownerName" class="form-label">Owner Full Name <span class="required-star">*</span></label>
          <input type="text" id="ownerName" name="name" value="{{ old('name', $owner->name) }}" class="form-control @error('name') is-invalid @enderror" required />
          @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group" style="margin-bottom:16px;">
          <label for="ownerEmail" class="form-label">Email Address <span class="required-star">*</span></label>
          <input type="email" id="ownerEmail" name="email" value="{{ old('email', $owner->email) }}" class="form-control @error('email') is-invalid @enderror" required />
          @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group" style="margin-bottom:20px;">
          <label for="ownerMobile" class="form-label">Mobile Number <span class="required-star">*</span></label>
          <input type="tel" id="ownerMobile" name="mobile" value="{{ old('mobile', $owner->mobile) }}" class="form-control @error('mobile') is-invalid @enderror" required />
          @error('mobile')<div class="form-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-actions" style="margin-top:8px;">
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Change Password -->
  <div style="display:flex;flex-direction:column;gap:22px;">
    <div class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Change Password</h3>
          <p class="card-subtitle">Update your owner login password</p>
        </div>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.settings.password') }}" novalidate>
          @csrf
          @method('PUT')
          <div class="form-group" style="margin-bottom:14px;">
            <label for="currentPassword" class="form-label">Current Password <span class="required-star">*</span></label>
            <input type="password" id="currentPassword" name="current_password" class="form-control @error('current_password') is-invalid @enderror" placeholder="Enter current password" required />
            @error('current_password')<div class="form-error">{{ $message }}</div>@enderror
          </div>

          <div class="form-group" style="margin-bottom:14px;">
            <label for="newPassword" class="form-label">New Password <span class="required-star">*</span></label>
            <input type="password" id="newPassword" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimum 6 characters" required />
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
          </div>

          <div class="form-group" style="margin-bottom:18px;">
            <label for="confirmPassword" class="form-label">Confirm New Password <span class="required-star">*</span></label>
            <input type="password" id="confirmPassword" name="password_confirmation" class="form-control" placeholder="Re-enter new password" required />
          </div>

          <div class="form-actions" style="margin-top:8px;">
            <button type="submit" class="btn btn-primary">Update Password</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Database Connection</h3>
          <p class="card-subtitle">Shared MySQL backend status</p>
        </div>
      </div>
      <div class="card-body">
        <p class="text-muted" style="font-size:0.87rem;">
          All properties, customer booking requests, tenants, rent records, and payments are persisted in your shared <strong>MySQL ({{ config('database.connections.mysql.database') }})</strong> database across both portals.
        </p>
      </div>
    </div>
  </div>
</section>
@endsection
