<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#060d1a">
    <title>@yield('title', config('app.name', 'Community SQLi Playground'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>

    @include('layouts.partials.icons')

    <nav class="navbar navbar-expand-lg sticky-top site-navbar" aria-label="Primary navigation">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}">
                <span class="brand-mark"><x-icon name="terminal" /></span>
                <span class="brand-text">Community SQLi Playground</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    @auth
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                                <x-icon name="layout-dashboard" /> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('challenges.*') ? 'active' : '' }}" href="{{ route('challenges.index') }}" @if (request()->routeIs('challenges.*')) aria-current="page" @endif>
                                <x-icon name="book-open" /> Challenges
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('leaderboard.*') ? 'active' : '' }}" href="{{ route('leaderboard.index') }}" @if (request()->routeIs('leaderboard.*')) aria-current="page" @endif>
                                <x-icon name="trophy" /> Leaderboard
                            </a>
                        </li>
                        @if (auth()->user()->isAdmin() || auth()->user()->isMentor())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('mentor.*') ? 'active' : '' }}" href="{{ route('mentor.index') }}" @if (request()->routeIs('mentor.*')) aria-current="page" @endif>
                                    <x-icon name="graduation-cap" /> Mentor
                                </a>
                            </li>
                        @endif
                        @if (auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif>
                                    <x-icon name="settings" /> Admin
                                </a>
                            </li>
                        @endif
                        <li class="nav-item nav-account">
                            <div class="d-flex align-items-center gap-2">
                                <a class="user-chip {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}" title="My Profile">
                                    <span class="avatar avatar-sm">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
                                    <span class="user-chip-name">{{ auth()->user()->name }}</span>
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success btn-icon" aria-label="Log out" title="Log out">
                                        <x-icon name="log-out" />
                                        <span class="d-lg-none d-xl-inline">Log out</span>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}">
                                <x-icon name="log-in" /> Log in
                            </a>
                        </li>
                        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                            <a class="btn btn-sm btn-success px-3 w-100" href="{{ route('register') }}">
                                <x-icon name="user-plus" /> Create Account
                            </a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="site-main" id="main-content">
        <div class="container py-4 py-lg-5">
            @if (session('status') && ! session('submission_result'))
                <div class="alert alert-success app-alert" role="status">
                    <x-icon name="check-circle" class="alert-icon" />
                    <div>{{ session('status') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger app-alert" role="alert">
                    <x-icon name="alert-triangle" class="alert-icon" />
                    <div>
                        <strong>Please review the form.</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-inner d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="brand-mark brand-mark-sm"><x-icon name="shield-check" /></span>
                    <div>
                        <div class="fw-semibold" style="color: var(--sqli-text)">Community SQLi Playground</div>
                        <div class="text-muted" style="font-size: 0.78rem">Learn the attack. Master the defense.</div>
                    </div>
                </div>
                <p class="text-muted footer-note mb-0">
                    Educational security challenges only. Labs use isolated dummy databases &mdash; never test SQL injection on systems you do not own.
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
