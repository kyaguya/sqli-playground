@extends('layouts.app')

@section('title', 'Forgot Password')

@section('content')
    <x-auth-shell eyebrow="Account recovery" title="Reset your password" subtitle="Enter your email address and we will generate a password reset link.">
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com" required autofocus autocomplete="username">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn btn-success w-100">
                <x-icon name="mail" /> Email Password Reset Link
            </button>
        </form>
        <p class="auth-switch">
            Remembered your password? <a href="{{ route('login') }}" class="fw-semibold">Back to log in</a>
        </p>
    </x-auth-shell>
@endsection
