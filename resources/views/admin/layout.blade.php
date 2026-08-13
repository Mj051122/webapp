<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>HIGH STREAK - Admin</title>
  @include('partials.favicon')
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
  @stack('styles')
</head>
<body>
<section id="admin-dashboard" class="admin-page active">
  <div class="admin-layout">

    {{-- SIDEBAR --}}
    <aside class="admin-sidebar">
      <div class="as-brand">
        <div class="as-brand-text">
          <span style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:2px;">
            <span class="accent">HIGH</span>&nbsp;STREAK
          </span>
          <small>ADMIN PANEL</small>
        </div>
        <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Collapse sidebar" aria-expanded="true">
          <i class="fas fa-angles-left"></i>
        </button>
      </div>
      <nav class="as-nav">
        @can('view dashboard')
          <a href="{{ route('admin.dashboard') }}" class="as-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" data-tooltip="Dashboard">
            <i class="fas fa-chart-pie"></i>
            <span class="as-link-label">Dashboard</span>
          </a>
        @endcan
        @can('view orders')
          @php $pendingCount = \App\Models\Order::where('status','Pending')->count(); @endphp
          <a href="{{ route('admin.orders') }}" class="as-link as-order-link {{ request()->routeIs('admin.orders') ? 'active' : '' }}" data-tooltip="Active Queue">
            <i class="fas fa-receipt"></i>
            <span class="as-link-label">Active Queue</span>
            @if($pendingCount > 0)
              <span class="as-pending-count">
                {{ $pendingCount }}
              </span>
            @endif
          </a>
        @endcan
        @can('update order status')
          <a href="{{ route('admin.kitchen') }}" class="as-link {{ request()->routeIs('admin.kitchen') ? 'active' : '' }}" data-tooltip="Kitchen Board">
            <i class="fas fa-fire-burner"></i>
            <span class="as-link-label">Kitchen Board</span>
          </a>
        @endcan
        @can('serve orders')
          <a href="{{ route('admin.cashier') }}" class="as-link {{ request()->routeIs('admin.cashier') ? 'active' : '' }}" data-tooltip="Cashier Panel">
            <i class="fas fa-cash-register"></i>
            <span class="as-link-label">Cashier Panel</span>
          </a>
        @endcan
        @can('view order history')
          <a href="{{ route('admin.all-orders') }}" class="as-link as-sublink {{ request()->routeIs('admin.all-orders') ? 'active' : '' }}" data-tooltip="Order History">
            <i class="fas fa-archive"></i>
            <span class="as-link-label">Order History</span>
          </a>
        @endcan
        @can('view products')
          <a href="{{ route('admin.products') }}" class="as-link {{ request()->routeIs('admin.products') ? 'active' : '' }}" data-tooltip="Menu & Inventory">
            <i class="fas fa-hamburger"></i>
            <span class="as-link-label">Menu & Inventory</span>
          </a>
        @endcan
        @can('manage categories')
          <a href="{{ route('admin.categories') }}" class="as-link {{ request()->routeIs('admin.categories') ? 'active' : '' }}" data-tooltip="Menu Categories">
            <i class="fas fa-tags"></i>
            <span class="as-link-label">Menu Categories</span>
          </a>
        @endcan
        @can('manage users')
          <a href="{{ route('admin.users.index') }}" class="as-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" data-tooltip="Users">
            <i class="fas fa-users-gear"></i>
            <span class="as-link-label">Users</span>
          </a>
        @endcan
        @can('manage roles')
          <a href="{{ route('admin.roles.index') }}" class="as-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" data-tooltip="Roles">
            <i class="fas fa-user-shield"></i>
            <span class="as-link-label">Roles</span>
          </a>
        @endcan
        @can('manage permissions')
          <a href="{{ route('admin.permissions.index') }}" class="as-link {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}" data-tooltip="Permissions">
            <i class="fas fa-key"></i>
            <span class="as-link-label">Permissions</span>
          </a>
        @endcan
        @can('view stock movements')
          <a href="{{ route('admin.stock-movements.index') }}" class="as-link {{ request()->routeIs('admin.stock-movements.*') ? 'active' : '' }}" data-tooltip="Stock Movements">
            <i class="fas fa-boxes-stacked"></i>
            <span class="as-link-label">Stock Movements</span>
          </a>
        @endcan
        @can('view activity logs')
          <a href="{{ route('admin.activity-logs.index') }}" class="as-link {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}" data-tooltip="Activity Logs">
            <i class="fas fa-clock-rotate-left"></i>
            <span class="as-link-label">Activity Logs</span>
          </a>
        @endcan
      </nav>
      <div class="as-footer">
        <a href="{{ route('home') }}" class="as-link" data-tooltip="View Store">
          <i class="fas fa-store"></i>
          <span class="as-link-label">View Store</span>
        </a>
        <form method="POST" action="{{ route('admin.logout') }}">
          @csrf
          <button type="submit" class="as-link" data-tooltip="Logout">
            <i class="fas fa-sign-out-alt"></i>
            <span class="as-link-label">Logout</span>
          </button>
        </form>
      </div>
    </aside>

    {{-- MAIN --}}
    <main class="admin-main">
      <header class="admin-topbar">
        <div class="at-left"><h2>@yield('page-title')</h2></div>
        <div class="at-right">
          <span class="at-date" id="liveClock"></span>
          <div class="at-user">
            <div class="at-avatar"><i class="fas fa-user"></i></div>
            <span>{{ auth()->user()?->name ?? 'Staff' }}</span>
          </div>
        </div>
      </header>

      <div class="admin-panel active">
        @yield('content')
      </div>
    </main>

  </div>
</section>

<script>
function updateClock() {
  const now = new Date();
  const days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const day = days[now.getDay()];
  const month = months[now.getMonth()];
  const date = now.getDate();
  let hours = now.getHours();
  const minutes = String(now.getMinutes()).padStart(2,'0');
  const ampm = hours >= 12 ? 'PM' : 'AM';
  hours = hours % 12 || 12;
  document.getElementById('liveClock').textContent = `${day}, ${month} ${date} \u2022 ${hours}:${minutes} ${ampm}`;
}
updateClock();
setInterval(updateClock, 1000);
</script>

<script src="{{ asset('js/admin.js') }}"></script>
@stack('scripts')
</body>
</html>
