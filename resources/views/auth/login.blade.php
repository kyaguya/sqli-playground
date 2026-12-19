@extends('layouts.app')

@section('title', 'Log In')

@section('content')
    <x-auth-shell eyebrow="Welcome back" title="Log in to your account" subtitle="Continue your SQL injection defense training.">
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com" required autofocus autocomplete="username">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password" required autocomplete="current-password">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="auth-links-row">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label" for="remember">Remember me</label>
                </div>
                <a href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-success w-100">
                Log In <x-icon name="arrow-right" />
            </button>
        </form>
        <p class="auth-switch">
            Need an account? <a href="{{ route('register') }}" class="fw-semibold">Create one</a>
        </p>
    </x-auth-shell>
@endsection
