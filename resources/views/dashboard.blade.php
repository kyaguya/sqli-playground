@extends('layouts.app')

@section('title', 'Participant Dashboard')

@section('content')
    <x-page-header eyebrow="Participant Dashboard" title="Welcome back, {{ auth()->user()->name }}" subtitle="Track your progress and continue learning how to identify, exploit, and defend against SQL injection.">
        <a href="{{ route('challenges.index') }}" class="btn btn-success">
            <x-icon name="book-open" /> Browse Challenges
        </a>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <x-stat-card label="Total Points" :value="$totalPoints" icon="award" tone="emerald" hint="Earned from completed labs" />
        </div>
        <div class="col-6 col-lg-3">
            <x-stat-card label="Completed" :value="$completedChallenges->count()" icon="check-circle" tone="cyan" hint="Challenges mastered" />
        </div>
        <div class="col-6 col-lg-3">
            <x-stat-card label="Available Challenges" :value="$activeChallenges->count()" icon="layers" tone="violet" hint="Active labs in the library" />
        </div>
        <div class="col-6 col-lg-3">
            <x-stat-card label="Learning Progress" :value="$progressPercent . '%'" icon="target" tone="amber" hint="Across active challenges" />
        </div>
    </div>

    <div class="card progress-card mb-4">
        <div class="card-body">
            <div class="progress-orb" style="--value: {{ $progressPercent }};" aria-hidden="true">
                <span>{{ $progressPercent }}%</span>
            </div>
            <div class="progress-copy">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <span class="fw-semibold">Overall progress</span>
                    <span class="text-muted small">{{ $completedChallenges->count() }} of {{ $activeChallenges->count() }} active challenges completed</span>
                </div>
                <div class="progress" role="progressbar" aria-label="Learning progress" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: {{ $progressPercent }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4 overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="book-open" /> Available Challenges</span>
                    <a href="{{ route('challenges.index') }}" class="section-link">View all <x-icon name="arrow-right" /></a>
                </div>
                @forelse ($activeChallenges as $challenge)
                    @php $done = isset($userProgress[$challenge->id]); @endphp
                    <div class="list-row">
                        <div class="list-row-main">
                            <div class="badge-row mb-2">
                                <span class="badge badge-category">{{ $challenge->category }}</span>
                                <span class="badge badge-{{ $challenge->difficulty }}">{{ ucfirst($challenge->difficulty) }}</span>
                                @if ($done)
                                    <span class="badge bg-success"><x-icon name="check" /> Completed</span>
                                @endif
                            </div>
                            <a href="{{ route('challenges.show', $challenge->slug) }}" class="list-row-title text-decoration-none">{{ $challenge->title }}</a>
                            <div class="text-muted small mt-1">{{ $challenge->points }} points</div>
                        </div>
                        <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success flex-shrink-0">
                            {{ $done ? 'Review' : 'Start' }} <x-icon name="arrow-right" />
                        </a>
                    </div>
                @empty
                    <x-empty-state icon="book-open" title="No active challenges yet" message="New educational labs will appear here once they are published." />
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
                            @forelse ($recentSubmissions as $submission)
                                <tr>
                                    <td>
                                        @if ($submission->challenge)
                                            <a href="{{ route('challenges.show', $submission->challenge->slug) }}" class="fw-semibold text-decoration-none">{{ $submission->challenge->title }}</a>
                                        @else
                                            <span class="text-muted">Removed challenge</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($submission->is_correct)
                                            <span class="badge bg-success"><x-icon name="check" /> Correct</span>
                                        @else
                                            <span class="badge bg-danger">Incorrect</span>
                                        @endif
                                    </td>
                                    <td>{{ $submission->points_awarded }}</td>
                                    <td class="text-muted small text-nowrap">{{ $submission->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <x-empty-state icon="flag" title="No submissions yet" message="Start your first challenge and submit a flag to see your history here." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4 overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="check-circle" /> Completed Challenges</span>
                    <span class="count-pill">{{ $completedChallenges->count() }}</span>
                </div>
                @forelse ($completedChallenges as $completed)
                    @if ($completed)
                        <a href="{{ route('challenges.show', $completed->slug) }}" class="list-row">
                            <span class="list-row-title">{{ $completed->title }}</span>
                            <span class="badge bg-success flex-shrink-0">+{{ $userProgress[$completed->id] ?? 0 }}</span>
                        </a>
                    @endif
                @empty
                    <x-empty-state icon="trophy" title="No completed challenges yet" message="Finish a lab to start building your progress list." />
                @endforelse
            </div>

            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="sparkles" /> Announcements
                </div>
                <div class="card-body">
                    @forelse ($announcements as $announcement)
                        <div class="feed-item">
                            <h2 class="feed-title">{{ $announcement->title }}</h2>
                            <p class="feed-body pre-line">{{ $announcement->body }}</p>
                            <span class="feed-meta">{{ $announcement->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No announcements right now.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
