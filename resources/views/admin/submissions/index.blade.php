@extends('layouts.app')

@section('title', 'Submission Monitoring')

@section('content')
    <x-page-header eyebrow="Administration" title="Submission Monitoring" subtitle="Review submission history. Submitted flags are stored only as hashes.">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            <x-icon name="arrow-left" /> Admin Dashboard
        </a>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-stat-card label="Total Submissions" :value="$stats['total']" icon="flag" tone="cyan" />
        </div>
        <div class="col-md-4">
            <x-stat-card label="Correct" :value="$stats['correct']" icon="check-circle" tone="emerald" />
        </div>
        <div class="col-md-4">
            <x-stat-card label="Incorrect" :value="$stats['incorrect']" icon="alert-circle" tone="rose" />
        </div>
    </div>

    <form method="GET" action="{{ route('admin.submissions.index') }}" class="card filter-card mb-4">
        <div class="card-body">
            <div class="d-flex flex-column flex-md-row gap-2">
                <label for="challenge-filter" class="visually-hidden">Filter by challenge</label>
                <select id="challenge-filter" name="challenge_id" class="form-select flex-grow-1" aria-label="Filter by challenge">
                    <option value="">All challenges</option>
                    @foreach ($challenges as $challenge)
                        <option value="{{ $challenge->id }}" @selected($selectedChallenge === $challenge->id)>{{ $challenge->title }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-success">
                    <x-icon name="filter" /> Filter
                </button>
                <a href="{{ route('admin.submissions.index') }}" class="btn btn-outline-secondary">
                    <x-icon name="rotate-ccw" /> Clear
                </a>
            </div>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <span class="d-inline-flex align-items-center gap-2"><x-icon name="history" /> Submission History</span>
            <span class="count-pill">{{ $submissions->total() }} total</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Challenge</th>
                        <th>Result</th>
                        <th>Points</th>
                        <th>IP</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($submissions as $submission)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $submission->user->name ?? 'Deleted user' }}</div>
                                <div class="text-muted small">{{ $submission->user->email ?? '' }}</div>
                            </td>
                            <td>{{ $submission->challenge->title ?? 'Deleted challenge' }}</td>
                            <td>
                                <span class="badge {{ $submission->is_correct ? 'bg-success' : 'bg-danger' }}">
                                    {{ $submission->is_correct ? 'Correct' : 'Incorrect' }}
                                </span>
                            </td>
                            <td>{{ $submission->points_awarded }}</td>
                            <td class="text-muted small">{{ $submission->ip_address ?? '—' }}</td>
                            <td class="text-muted small text-nowrap">{{ $submission->created_at->format('M j, Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state icon="flag" title="No submissions recorded" message="Flag attempts will appear here once participants submit answers." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($submissions->hasPages())
            <div class="card-footer">{{ $submissions->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
