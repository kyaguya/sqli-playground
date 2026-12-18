@extends('layouts.app')

@section('title', 'Participant Dashboard')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Welcome back, {{ auth()->user()->name }}</h1>
            <p class="text-muted mb-0">Track your progress and continue learning about SQL injection defense.</p>
        </div>
        <a href="{{ route('challenges.index') }}" class="btn btn-success">Browse Challenges</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="stat-value">{{ $totalPoints }}</div>
                    <div class="stat-label">Total Points</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="stat-value">{{ $completedChallenges->count() }}</div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="stat-value">{{ $activeChallenges->count() }}</div>
                    <div class="stat-label">Available Challenges</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="stat-value">{{ $progressPercent }}%</div>
                    <div class="stat-label">Learning Progress</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <span class="fw-semibold">Overall progress</span>
                <span class="text-muted small">{{ $completedChallenges->count() }} of {{ $activeChallenges->count() }} active challenges completed</span>
            </div>
            <div class="progress" role="progressbar" aria-label="Learning progress" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {{ $progressPercent }}%"></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Available Challenges</span>
                    <a href="{{ route('challenges.index') }}" class="small">View all</a>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($activeChallenges as $challenge)
                        @php $done = isset($userProgress[$challenge->id]); @endphp
                        <div class="list-group-item bg-transparent border-secondary d-flex justify-content-between align-items-center gap-3 py-3">
                            <div>
                                <div class="d-flex flex-wrap gap-2 mb-1">
                                    <span class="badge badge-category">{{ $challenge->category }}</span>
                                    <span class="badge badge-{{ $challenge->difficulty }}">{{ ucfirst($challenge->difficulty) }}</span>
                                    @if ($done)
                                        <span class="badge bg-success text-dark">Completed</span>
                                    @endif
                                </div>
                                <a href="{{ route('challenges.show', $challenge->slug) }}" class="fw-semibold text-decoration-none">{{ $challenge->title }}</a>
                                <div class="text-muted small">{{ $challenge->points }} points</div>
                            </div>
                            <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success">
                                {{ $done ? 'Review' : 'Start' }}
                            </a>
                        </div>
                    @empty
                        <div class="p-3 text-muted">No active challenges are available yet.</div>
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
                            @forelse ($recentSubmissions as $submission)
                                <tr>
                                    <td>
                                        @if ($submission->challenge)
                                            <a href="{{ route('challenges.show', $submission->challenge->slug) }}">{{ $submission->challenge->title }}</a>
                                        @else
                                            <span class="text-muted">Removed challenge</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($submission->is_correct)
                                            <span class="badge bg-success text-dark">Correct</span>
                                        @else
                                            <span class="badge bg-danger">Incorrect</span>
                                        @endif
                                    </td>
                                    <td>{{ $submission->points_awarded }}</td>
                                    <td class="text-muted small">{{ $submission->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted text-center py-3">No submissions yet. Start your first challenge!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">Completed Challenges</div>
                <div class="list-group list-group-flush">
                    @forelse ($completedChallenges as $completed)
                        @if ($completed)
                            <div class="list-group-item bg-transparent border-secondary d-flex justify-content-between align-items-center">
                                <a href="{{ route('challenges.show', $completed->slug) }}" class="text-decoration-none">{{ $completed->title }}</a>
                                <span class="badge bg-success text-dark">+{{ $userProgress[$completed->id] ?? 0 }}</span>
                            </div>
                        @endif
                    @empty
                        <div class="p-3 text-muted small">No completed challenges yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">Announcements</div>
                <div class="card-body">
                    @forelse ($announcements as $announcement)
                        <div class="mb-3 {{ $loop->last ? 'mb-0' : 'border-bottom border-secondary pb-3' }}">
                            <h2 class="h6 mb-1">{{ $announcement->title }}</h2>
                            <p class="text-muted small mb-1 pre-line">{{ $announcement->body }}</p>
                            <span class="text-muted small">{{ $announcement->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No announcements right now.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
