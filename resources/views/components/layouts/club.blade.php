<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>iChit · {{ $unitName }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @livewireStyles
</head>
<body>
    <div class="app-shell">
        <header class="topbar">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">i</span>
                <span><strong>Social</strong><small>{{ $unitName }} ledger</small></span>
            </a>
            <div class="topbar-right">
                <span class="live-indicator">LIVE LEDGER</span>
                <span class="user-greeting">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</span>
                <span class="today">{{ now()->format('D, j M Y') }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form>
            </div>
        </header>
        <div class="workspace">
            <aside class="sidebar">
                <p class="nav-label">WORKSPACE</p>
        @if (auth()->user()->is_admin)
            @foreach (['home' => 'Overview', 'sales' => 'Sales', 'members' => 'Members', 'inventory' => 'Inventory', 'reports' => 'Reports'] as $route => $label)
                <a class="nav-link {{ request()->routeIs($route) ? 'selected' : '' }}" href="{{ route($route) }}">
                    <span class="nav-dot"></span>{{ $label }}
                    @if ($route === 'sales') <span class="nav-shortcut">POS</span> @endif
                </a>
            @endforeach
        @else
            <a class="nav-link {{ request()->routeIs('sales') ? 'selected' : '' }}" href="{{ route('sales') }}"><span class="nav-dot"></span>Point of sale</a>
        @endif
        <a class="nav-link {{ request()->routeIs('profile') ? 'selected' : '' }}" href="{{ route('profile') }}"><span class="nav-dot"></span>My account & bill</a>
                @if (auth()->user()->is_admin)
                    <p class="nav-label nav-label-spaced">ADMINISTRATION</p>
            <a class="nav-link {{ request()->routeIs('admin.members') ? 'selected' : '' }}" href="{{ route('admin.members') }}"><span class="nav-dot"></span>Members & access</a>
                    <a class="nav-link {{ request()->routeIs('settings') ? 'selected' : '' }}" href="{{ route('settings') }}"><span class="nav-dot"></span>Club settings</a>
                @endif
                <div class="sidebar-bottom"><span class="status-pip"></span><span>MySQL connected</span></div>
            </aside>
            <main class="main-content">
                @if (session()->has('notice'))<div class="flash" role="status">{{ session('notice') }}</div>@endif
                @error('sale')<div class="flash error">{{ $message }}</div>@enderror
                {{ $slot }}
                <footer class="footer"><span>iChit · Social Club Ledger</span><span></span></footer>
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
