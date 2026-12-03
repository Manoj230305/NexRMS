<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'NexRent — Find Your Perfect Place to Call Home')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('user/css/style.css') }}">
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('user/css/responsive.css') }}">
</head>
<body data-page="@yield('page', 'home')">
  <header id="site-header" class="site-header">
    <div class="container navbar">
      <a href="{{ route('home') }}" class="brand-logo">
        <span class="brand-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6"/></svg>
        </span>
        <span class="brand-name">Nex<span>Rent</span></span>
      </a>

      <nav class="nav-links" aria-label="Primary Navigation">
        <a href="{{ route('home') }}" class="nav-link {{ ($activePage ?? '') === 'home' ? 'active' : '' }}">Home</a>
        <a href="{{ route('properties.index') }}" class="nav-link {{ ($activePage ?? '') === 'properties' ? 'active' : '' }}">Properties</a>
        <a href="{{ route('home') }}#about" class="nav-link">About Us</a>
        <a href="{{ route('home') }}#contact" class="nav-link">Contact Us</a>
      </nav>

      <div class="nav-actions">
        @auth
          @if(auth()->user()->isCustomer())
            @php
              $parts = preg_split('/\s+/', trim(auth()->user()->name));
              $initials = collect($parts)->take(2)->map(fn($p) => strtoupper(substr($p, 0, 1)))->implode('');
              $firstName = $parts[0] ?? auth()->user()->name;
            @endphp
            <div class="user-pill" title="{{ auth()->user()->email }}">
              <span class="user-avatar">{{ $initials }}</span>
              <span>{{ $firstName }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
              @csrf
              <button type="submit" class="btn btn-outline btn-sm">Logout</button>
            </form>
          @elseif(auth()->user()->isOwner())
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline btn-sm">Admin Portal</a>
          @endif
        @else
          <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Login</a>
        @endauth
      </div>

      <button type="button" id="mobile-menu-toggle" class="mobile-menu-btn" aria-label="Toggle Menu" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>
  </header>

  @if(session('success') || session('error'))
    <div id="toast-container" class="toast-container">
      @if(session('success'))
        <div class="toast toast-success">{{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="toast" style="border-left:4px solid #dc2626;">{{ session('error') }}</div>
      @endif
    </div>
  @endif

  <main>
    @yield('content')
  </main>

  <footer id="site-footer" class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <a href="{{ route('home') }}" class="brand-logo">
            <span class="brand-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9 21v-6a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v6"/></svg>
            </span>
            <span class="brand-name">Nex<span>Rent</span></span>
          </a>
          <p>Direct owner-managed residential rental homes across Madurai. Clean agreements, zero brokerage, and responsive maintenance.</p>
        </div>

        <div>
          <h3 class="footer-heading">Quick Links</h3>
          <ul class="footer-links">
            <li><a href="{{ route('home') }}">Home</a></li>
            <li><a href="{{ route('properties.index') }}">Browse Properties</a></li>
            <li><a href="{{ route('home') }}#about">About Us</a></li>
            <li><a href="{{ route('home') }}#contact">Contact Us</a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading">Contact Details</h3>
          <ul class="footer-links">
            <li><span>{{ $ownerInfo['name'] }}</span></li>
            <li><a href="tel:{{ preg_replace('/\s+/', '', $ownerInfo['mobile']) }}">{{ $ownerInfo['mobile'] }}</a></li>
            <li><a href="mailto:{{ $ownerInfo['email'] }}">{{ $ownerInfo['email'] }}</a></li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <span>&copy; {{ date('Y') }} NexRent. All rights reserved.</span>
        <span class="footer-rights">Rights @ <a href="https://nexgendev.in" target="_blank" rel="noopener noreferrer">nexgendev.in</a></span>
      </div>
    </div>
  </footer>

  <script src="{{ asset('user/js/ui.js') }}"></script>
  @stack('scripts')
</body>
</html>
