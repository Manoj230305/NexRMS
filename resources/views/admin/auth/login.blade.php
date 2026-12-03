<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign In — RentNest Admin Portal</title>
  <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}" />
</head>
<body class="login-page" data-page="login">
  <main class="login-split">
    <!-- Left Architectural Showcase -->
    <section class="login-showcase" aria-hidden="true">
      <div class="login-showcase-bg"></div>
      <div class="login-showcase-overlay"></div>

      <div class="login-showcase-content">
        <div class="login-showcase-top">
          <div class="login-showcase-brand">
            <span class="brand-logo-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 10.5L12 3l9 7.5" />
                <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5" />
                <path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6" />
              </svg>
            </span>
            <span>RentNest</span>
          </div>
          <span class="login-showcase-badge">Owner Admin Portal</span>
        </div>

        <div class="login-showcase-hero">
          <div class="login-showcase-eyebrow">Residential Portfolio Suite</div>
          <h2>Curated rental management, designed with clarity.</h2>
          <p>
            Oversee units, track tenant agreements, monitor monthly rent collections, and export clean financial summaries from one unified workspace.
          </p>
        </div>

        <div class="login-glass-preview">
          <div>
            <div class="glass-stat-label">Managed Portfolio</div>
            <div class="glass-stat-value">{{ $totalUnits }} Units</div>
          </div>
          <div>
            <div class="glass-stat-label">Monthly Target</div>
            <div class="glass-stat-value">₹{{ number_format($monthlyTarget, 0) }}</div>
          </div>
          <div>
            <div class="glass-stat-label">Active Occupancy</div>
            <div class="glass-stat-value">{{ $occupancyPct }}%</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Right Clean Login Form -->
    <section class="login-panel">
      <div class="login-form-shell">
        <div class="login-mobile-brand">
          <span class="brand-logo-icon">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 10.5L12 3l9 7.5" />
              <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5" />
              <path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6" />
            </svg>
          </span>
          <span>RentNest Admin</span>
        </div>

        <div class="login-header">
          <h1>Welcome back</h1>
          <p>Sign in to manage your properties, tenants, and rent ledger.</p>
        </div>

        <div class="demo-notice" role="note">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="16" x2="12" y2="12" />
            <line x1="12" y1="8" x2="12.01" y2="8" />
          </svg>
          <div>
            <strong>Owner Access Only:</strong> Protected by Laravel session authentication &amp; role middleware.
          </div>
        </div>

        <form method="POST" action="{{ route('admin.login.submit') }}" id="loginForm" novalidate>
          @csrf
          <div class="form-group" style="margin-bottom: 18px;">
            <label for="loginEmail" class="form-label">Owner Email <span class="required-star">*</span></label>
            <input
              type="email"
              id="loginEmail"
              name="email"
              class="form-control @error('email') is-invalid @enderror"
              value="{{ old('email', 'admin@rentnex.demo') }}"
              placeholder="admin@rentnex.demo"
              autocomplete="email"
              required
            />
            @error('email')
              <div class="form-error">{{ $message }}</div>
            @enderror
          </div>

          <div class="form-group" style="margin-bottom: 22px;">
            <label for="loginPassword" class="form-label">Password <span class="required-star">*</span></label>
            <div class="password-input-wrap">
              <input
                type="password"
                id="loginPassword"
                name="password"
                class="form-control @error('password') is-invalid @enderror"
                placeholder="Enter password (min. 6 characters)"
                autocomplete="current-password"
                required
              />
              <button
                type="button"
                class="password-toggle-btn"
                id="togglePasswordBtn"
                aria-label="Show password"
                title="Show or hide password"
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
              </button>
            </div>
            @error('password')
              <div class="form-error">{{ $message }}</div>
            @enderror
          </div>

          <button type="submit" class="btn btn-primary btn-lg btn-block">
            Sign In to Workspace
          </button>
        </form>

        <div class="login-footer-hint">
          <span>Seeded Owner: <code>admin@rentnex.demo</code> / <code>rentnex123</code></span>
          <button type="button" class="dropdown-link-btn" id="fillDemoBtn">Fill Demo</button>
        </div>

        <div style="margin-top:16px;text-align:center;">
          <a href="{{ route('home') }}" class="dropdown-link-btn">&larr; Back to User Portal</a>
        </div>
      </div>
    </section>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const toggleBtn = document.getElementById('togglePasswordBtn');
      const passwordInput = document.getElementById('loginPassword');
      const fillDemoBtn = document.getElementById('fillDemoBtn');
      const emailInput = document.getElementById('loginEmail');

      if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function () {
          passwordInput.type = passwordInput.type === 'password' ? 'text' : 'password';
        });
      }

      if (fillDemoBtn) {
        fillDemoBtn.addEventListener('click', function () {
          emailInput.value = 'admin@rentnex.demo';
          passwordInput.value = 'rentnex123';
        });
      }
    });
  </script>
</body>
</html>
