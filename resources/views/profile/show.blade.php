@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
    <x-page-header eyebrow="Account" title="My Profile" subtitle="Manage your display details and review your progress." />

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="user" /> Profile Details
                </div>
                <div class="card-body">
                    <div class="profile-avatar-row">
                        <span class="avatar avatar-lg">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                        <div>
                            <h2 class="profile-name">{{ $user->name }}</h2>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                <span class="badge badge-category">{{ ucfirst($user->role) }}</span>
                                <span class="text-muted small">{{ $user->email }}</span>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="name" class="form-label">Display name</label>
                            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="bio" class="form-label">Bio</label>
                            <textarea id="bio" name="bio" rows="3" class="form-control @error('bio') is-invalid @enderror" placeholder="Share what you are learning about SQL security." maxlength="2000">{{ old('bio', $user->bio) }}</textarea>
                            @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="profile-email">Email</label>
                            <input id="profile-email" type="email" value="{{ $user->email }}" class="form-control" disabled>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <x-icon name="check" /> Save Profile
                        </button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="bar-chart" /> Summary
                </div>
                <div class="card-body">
                    <div class="meta-row">
                        <span class="meta-label">Role</span>
                        <span class="meta-value">{{ ucfirst($user->role) }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Completed challenges</span>
                        <span class="meta-value">{{ $progress->count() }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Total points</span>
                        <span class="fw-semibold text-success">{{ $totalPoints }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card mb-4 overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="check-circle" /> Completed Challenges</span>
                    <span class="count-pill">{{ $progress->count() }}</span>
                </div>
                @forelse ($progress as $item)
                    @if ($item->challenge)
                        <a href="{{ route('challenges.show', $item->challenge->slug) }}" class="list-row">
                            <div class="list-row-main">
                                <div class="list-row-title">{{ $item->challenge->title }}</div>
                                <div class="text-muted small">{{ $item->completed_at?->format('M j, Y') }}</div>
                            </div>
                            <span class="badge bg-success">+{{ $item->points_awarded }} pts</span>
                        </a>
                    @endif
                @empty
                    <x-empty-state icon="trophy" title="No completed challenges yet" message="Complete a challenge to see it in your profile.">
                        <a href="{{ route('challenges.index') }}" class="btn btn-sm btn-outline-success">Browse Challenges</a>
                    </x-empty-state>
                @endforelse
            </div>

            <div class="card overflow-hidden">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="history" /> Recent Submissions
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Challenge</th>
                                <th>Result</th>
                                <th>Points</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($submissions as $submission)
                                <tr>
                                    <td>
                                        @if ($submission->challenge)
                                            <a href="{{ route('challenges.show', $submission->challenge->slug) }}" class="fw-semibold text-decoration-none">{{ $submission->challenge->title }}</a>
                                        @else
                                            <span class="text-muted">Removed challenge</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $submission->is_correct ? 'bg-success' : 'bg-danger' }}">
                                            {{ $submission->is_correct ? 'Correct' : 'Incorrect' }}
                                        </span>
                                    </td>
                                    <td>{{ $submission->points_awarded }}</td>
                                    <td class="text-muted small text-nowrap">{{ $submission->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <x-empty-state icon="flag" title="No submissions yet" message="Your flag attempts will appear here." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
