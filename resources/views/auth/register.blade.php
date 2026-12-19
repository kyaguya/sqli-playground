@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <x-auth-shell eyebrow="Get started" title="Create your participant account" subtitle="Track progress, collect flags, and build defensive SQL skills.">
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Display name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="How you appear on the leaderboard" required autofocus autocomplete="name">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com" required autocomplete="username">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                    <div class="form-text">Use at least 8 characters.</div>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn btn-success w-100">
                Create Account <x-icon name="arrow-right" />
            </button>
        </form>
        <p class="auth-switch">
            Already registered? <a href="{{ route('login') }}" class="fw-semibold">Log in</a>
        </p>
    </x-auth-shell>
@endsection
