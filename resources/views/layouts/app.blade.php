<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MediBridge — Care that meets you')</title>
    <meta name="description" content="MediBridge connects patients with verified doctors for secure online consultations and simple payments.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="@yield('body-class')">
    <header class="site-header" data-header>
        <div class="container nav-wrap">
            <a href="{{ route('home') }}" class="brand" aria-label="MediBridge home">
                <span class="brand-mark"><x-icon name="stethoscope" /></span>
                <span>Medi<span>Bridge</span></span>
            </a>
            <button class="menu-button" type="button" data-menu-button aria-label="Open navigation" aria-expanded="false">
                <x-icon name="menu" class="menu-open" />
                <x-icon name="x" class="menu-close" />
            </button>
            <nav class="main-nav" data-menu>
                <a href="{{ route('doctors.index') }}" @class(['active' => request()->routeIs('doctors.*')])>Find doctors</a>
                <a href="{{ route('home') }}#how-it-works">How it works</a>
                <a href="{{ route('home') }}#features">Care services</a>
                @auth
                    <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
                    <div class="nav-user">
                        <span class="avatar avatar-sm">{{ collect(explode(' ', auth()->user()->name))->map(fn($n) => mb_substr($n, 0, 1))->take(2)->join('') }}</span>
                        <span>{{ auth()->user()->name }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-logout" aria-label="Sign out"><x-icon name="logout" /></button></form>
                @else
                    <a href="{{ route('login') }}">Sign in</a>
                    <a class="button button-sm" href="{{ route('register') }}">Get started <x-icon name="arrow" /></a>
                @endauth
            </nav>
        </div>
    </header>

    @if(session('success') || session('error'))
        <div class="container flash-wrap">
            <div class="flash {{ session('error') ? 'flash-error' : 'flash-success' }}">
                <x-icon name="{{ session('error') ? 'info' : 'check' }}" />
                <span>{{ session('error') ?: session('success') }}</span>
            </div>
        </div>
    @endif

    <main>@yield('content')</main>

    @hasSection('minimal-footer')
    @else
        <footer class="site-footer">
            <div class="container footer-grid">
                <div class="footer-about">
                    <a href="{{ route('home') }}" class="brand brand-light"><span class="brand-mark"><x-icon name="stethoscope" /></span><span>Medi<span>Bridge</span></span></a>
                    <p>Thoughtful virtual care for people across Bangladesh—clear, connected, and built around trust.</p>
                    <div class="trust-line"><x-icon name="shield" /> Encrypted connections & verified payment callbacks</div>
                </div>
                <div><h4>Care</h4><a href="{{ route('doctors.index') }}">Find a doctor</a><a href="{{ route('home') }}#features">Services</a><a href="{{ route('home') }}#how-it-works">How it works</a></div>
                <div><h4>Account</h4><a href="{{ route('register') }}">Patient sign up</a><a href="{{ route('register', ['role' => 'doctor']) }}">Join as doctor</a><a href="{{ route('login') }}">Sign in</a></div>
                <div><h4>Important</h4><p class="footer-note">MediBridge is for scheduled care, not emergencies. If someone is in immediate danger, contact local emergency services.</p></div>
            </div>
            <div class="container footer-bottom"><span>© {{ now()->year }} MediBridge.</span><span>Made for accessible care in Bangladesh.</span></div>
        </footer>
    @endif
    @stack('scripts')
</body>
</html>
