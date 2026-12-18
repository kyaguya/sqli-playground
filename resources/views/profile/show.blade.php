@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">My Profile</h1>
        <p class="text-muted mb-0">Manage your display details and review your progress.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header">Profile Details</div>
                <div class="card-body">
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
                            <textarea id="bio" name="bio" rows="3" class="form-control @error('bio') is-invalid @enderror" maxlength="2000">{{ old('bio', $user->bio) }}</textarea>
                            @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                        </div>
                        <button type="submit" class="btn btn-success">Save Profile</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Summary</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span class="text-muted">Role</span><span>{{ ucfirst($user->role) }}</span></div>
                    <div class="d-flex justify-content-between mb-2"><span class="text-muted">Completed challenges</span><span>{{ $progress->count() }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Total points</span><span class="fw-semibold text-success">{{ $totalPoints }}</span></div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header">Completed Challenges</div>
                <div class="list-group list-group-flush">
                    @forelse ($progress as $item)
                        @if ($item->challenge)
                            <div class="list-group-item bg-transparent border-secondary d-flex justify-content-between align-items-center">
                                <a href="{{ route('challenges.show', $item->challenge->slug) }}" class="text-decoration-none">{{ $item->challenge->title }}</a>
                                <span class="text-muted small">{{ $item->completed_at?->format('M j, Y') }} &middot; +{{ $item->points_awarded }} pts</span>
                            </div>
                        @endif
                    @empty
                        <div class="p-3 text-muted small">No completed challenges yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">Recent Submissions</div>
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
                                            <a href="{{ route('challenges.show', $submission->challenge->slug) }}">{{ $submission->challenge->title }}</a>
                                        @else
                                            <span class="text-muted">Removed challenge</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $submission->is_correct ? 'bg-success text-dark' : 'bg-danger' }}">
                                            {{ $submission->is_correct ? 'Correct' : 'Incorrect' }}
                                        </span>
                                    </td>
                                    <td>{{ $submission->points_awarded }}</td>
                                    <td class="text-muted small">{{ $submission->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No submissions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
