<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HIGH STREAK - Staff Portal</title>
  @include('partials.favicon')
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>

@php
  $selectedPortal = $selectedPortal ?? 'admin';
  $selectedCard = $portalCards[$selectedPortal] ?? $portalCards['admin'];
  $bestSellerCards = collect($bestSellerCards ?? []);
  $portalFacts = [
    [
      'icon' => 'fa-shield-halved',
      'label' => 'Access',
      'text' => 'Role-based gate checks protect every staff workspace.',
    ],
    [
      'icon' => 'fa-clipboard-check',
      'label' => 'Orders',
      'text' => 'Active queue views separate new, preparing, and ready tickets.',
    ],
    [
      'icon' => 'fa-boxes-stacked',
      'label' => 'Inventory',
      'text' => 'Menu stock is validated before order creation and staff updates.',
    ],
    [
      'icon' => 'fa-receipt',
      'label' => 'History',
      'text' => 'Order records keep item snapshots for cleaner reports.',
    ],
  ];
@endphp

<section id="staff-portal-login" class="admin-page active">
  <div class="staff-portal-wrap">
    <header class="staff-portal-head">
      <a class="staff-portal-brand" href="{{ route('home') }}">
        <span class="accent">HIGH</span>&nbsp;STREAK
      </a>
      <div>
        <span>Secure Staff Access</span>
        <strong>One login. Role-based permissions.</strong>
      </div>
    </header>

    <main class="staff-portal-shell">
      <section class="staff-portal-intro" aria-labelledby="staff-portal-title">
        <div class="staff-portal-hero-copy">
          <span class="staff-portal-eyebrow">HIGH STREAK Staff Portal</span>
          <h1 id="staff-portal-title">Choose your workspace</h1>
          <p>Select the portal that matches your staff account. Your username, password, role, and Spatie permissions are checked before access is granted.</p>
        </div>

        <div class="staff-portal-brief" aria-label="Staff operations brief">
          <div class="staff-portal-brief-head">
            <span>Shift Brief</span>
            <strong>Built for controlled restaurant operations</strong>
          </div>
          <div class="staff-portal-facts">
            @foreach($portalFacts as $fact)
              <div class="staff-portal-fact">
                <i class="fas {{ $fact['icon'] }}"></i>
                <div>
                  <strong>{{ $fact['label'] }}</strong>
                  <span>{{ $fact['text'] }}</span>
                </div>
              </div>
            @endforeach
          </div>
        </div>

        @include('admin.partials.menu-performance-carousel', [
            'products' => $bestSellerCards,
            'title' => 'Menu Performance Snapshot',
            'subtitle' => 'High-demand items for shift awareness',
            'context' => 'Operational Context',
        ])

        {{--
        <div class="staff-portal-showcase" aria-label="Menu and dashboard highlights">
          <div class="staff-showcase-head">
            <div>
              <span>Menu Performance Snapshot</span>
              <strong>High-demand items for shift awareness</strong>
            </div>
            <small>Operational Context</small>
          </div>

          <div class="staff-carousel" aria-label="Auto-scrolling best selling menu items">
            <div class="staff-carousel-track">
              @foreach($carouselCards as $card)
                <article class="staff-product-card">
                  <img
                    src="{{ $card['image_url'] }}"
                    alt="{{ $card['name'] }}"
                    onerror="this.src='{{ \App\Models\Category::DEFAULT_IMAGE_URL }}'"
                  >
                  <div>
                    <span>{{ $card['category'] }}</span>
                    <strong>{{ $card['name'] }}</strong>
                    <small>&#8369;{{ $card['price'] }} · Best seller</small>
                  </div>
                </article>
              @endforeach
            </div>
          </div>

          <div class="staff-ops-hooks" aria-label="Dashboard preview">
            @foreach($opsHooks as $hook)
              <div class="staff-ops-hook">
                <i class="fas {{ $hook['icon'] }}"></i>
                <div>
                  <strong>{{ $hook['label'] }}</strong>
                  <span>{{ $hook['text'] }}</span>
                </div>
              </div>
            @endforeach
          </div>
        </div>
        --}}

        <div class="staff-portal-grid" aria-label="Staff portal options">
          @foreach($portalCards as $portalKey => $portal)
            <a
              href="{{ route('admin.login', ['portal' => $portalKey]) }}"
              class="staff-portal-card {{ $selectedPortal === $portalKey ? 'is-selected' : '' }}"
              aria-current="{{ $selectedPortal === $portalKey ? 'true' : 'false' }}"
            >
              <span class="staff-portal-icon"><i class="fas {{ $portal['icon'] }}"></i></span>
              <span class="staff-portal-card-copy">
                <strong>{{ $portal['title'] }}</strong>
                <small>{{ $portal['description'] }}</small>
              </span>
              <span class="staff-portal-continue">
                Continue <i class="fas fa-arrow-right"></i>
              </span>
            </a>
          @endforeach
        </div>
      </section>

      <aside class="staff-login-panel" aria-label="{{ $selectedCard['title'] }} sign in">
        <div class="staff-login-panel-head">
          <span class="staff-login-icon"><i class="fas {{ $selectedCard['icon'] }}"></i></span>
          <div>
            <span>Sign in to</span>
            <h2>{{ $selectedCard['title'] }}</h2>
          </div>
        </div>
        <p>{{ $selectedCard['description'] }}</p>

        @if ($errors->any())
          <div class="login-error">
            <i class="fas fa-circle-exclamation"></i>
            <span>{{ $errors->first() }}</span>
          </div>
        @endif

        <form method="POST" action="{{ route('admin.authenticate') }}" class="staff-login-form">
          @csrf
          <input type="hidden" name="portal" value="{{ $selectedPortal }}">

          <div class="form-group">
            <label class="form-label">Username</label>
            <div class="staff-login-input-wrap">
              <i class="fas fa-user"></i>
              <input type="text" class="form-input" name="username" placeholder="Enter username" value="{{ old('username') }}" autocomplete="username" required autofocus>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Password</label>
            <div class="staff-login-input-wrap">
              <i class="fas fa-key"></i>
              <input type="password" class="form-input" name="password" id="staffPasswordInput" placeholder="Enter password" autocomplete="current-password" required>
              <button type="button" class="staff-password-toggle" id="staffPasswordToggle" aria-label="Show password">
                <i class="fas fa-eye"></i>
              </button>
            </div>
          </div>

          <label class="toggle-label login-remember">
            <span class="toggle">
              <input type="checkbox" name="remember" value="1">
              <span class="toggle-slider"></span>
            </span>
            Remember me
          </label>

          <button type="submit" class="btn btn-primary btn-block btn-lg">
            <i class="fas fa-sign-in-alt"></i> Sign In
          </button>
        </form>

        <div class="staff-login-note">
          <i class="fas fa-lock"></i>
          <span>Each portal only accepts matching staff roles. Failed attempts use one generic security message.</span>
        </div>

      </aside>
    </main>
  </div>
</section>

<script src="{{ asset('js/admin.js') }}"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('staffPasswordInput');
    const toggleButton = document.getElementById('staffPasswordToggle');

    if (!passwordInput || !toggleButton) {
      return;
    }

    toggleButton.addEventListener('click', function () {
      const shouldShow = passwordInput.type === 'password';
      passwordInput.type = shouldShow ? 'text' : 'password';
      toggleButton.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');

      const icon = toggleButton.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-eye', !shouldShow);
        icon.classList.toggle('fa-eye-slash', shouldShow);
      }
    });
  });
</script>
</body>
</html>
