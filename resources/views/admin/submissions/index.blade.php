@extends('layouts.app')

@section('title', 'Submission Monitoring')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Submission Monitoring</h1>
            <p class="text-muted mb-0">Review submission history. Submitted flags are stored only as hashes.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-success">Admin Dashboard</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="stat-value">{{ $stats['total'] }}</div><div class="stat-label">Total Submissions</div></div></div></div>
        <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="stat-value">{{ $stats['correct'] }}</div><div class="stat-label">Correct</div></div></div></div>
        <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="stat-value">{{ $stats['incorrect'] }}</div><div class="stat-label">Incorrect</div></div></div></div>
    </div>

    <form method="GET" action="{{ route('admin.submissions.index') }}" class="card mb-4">
        <div class="card-body d-flex flex-column flex-md-row gap-2">
            <select name="challenge_id" class="form-select" aria-label="Filter by challenge">
                <option value="">All challenges</option>
                @foreach ($challenges as $challenge)
                    <option value="{{ $challenge->id }}" @selected($selectedChallenge === $challenge->id)>{{ $challenge->title }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-success">Filter</button>
            <a href="{{ route('admin.submissions.index') }}" class="btn btn-outline-success">Clear</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>User</th><th>Challenge</th><th>Result</th><th>Points</th><th>IP</th><th>Time</th></tr>
                </thead>
                <tbody>
                    @forelse ($submissions as $submission)
                        <tr>
                            <td>
                                <div>{{ $submission->user->name ?? 'Deleted user' }}</div>
                                <div class="text-muted small">{{ $submission->user->email ?? '' }}</div>
                            </td>
                            <td>{{ $submission->challenge->title ?? 'Deleted challenge' }}</td>
                            <td><span class="badge {{ $submission->is_correct ? 'bg-success text-dark' : 'bg-danger' }}">{{ $submission->is_correct ? 'Correct' : 'Incorrect' }}</span></td>
                            <td>{{ $submission->points_awarded }}</td>
                            <td class="text-muted small">{{ $submission->ip_address ?? '—' }}</td>
                            <td class="text-muted small">{{ $submission->created_at->format('M j, Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No submissions recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($submissions->hasPages())
            <div class="card-footer">{{ $submissions->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
