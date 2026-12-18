@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Administration</h1>
            <p class="text-muted mb-0">Monitor the platform, manage users, and curate educational challenges.</p>
        </div>
        <a href="{{ route('admin.challenges.create') }}" class="btn btn-success">New Challenge</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-2">
            <div class="card stat-card h-100"><div class="card-body"><div class="stat-value">{{ $stats['total_users'] }}</div><div class="stat-label">Users</div></div></div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card stat-card h-100"><div class="card-body"><div class="stat-value">{{ $stats['total_challenges'] }}</div><div class="stat-label">Challenges</div></div></div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card stat-card h-100"><div class="card-body"><div class="stat-value">{{ $stats['active_challenges'] }}</div><div class="stat-label">Active</div></div></div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card stat-card h-100"><div class="card-body"><div class="stat-value">{{ $stats['inactive_challenges'] }}</div><div class="stat-label">Drafts</div></div></div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card stat-card h-100"><div class="card-body"><div class="stat-value">{{ $stats['total_submissions'] }}</div><div class="stat-label">Submissions</div></div></div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card stat-card h-100"><div class="card-body"><div class="stat-value">{{ $stats['correct_submissions'] }}</div><div class="stat-label">Correct</div></div></div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Recent Submissions</span>
                    <a href="{{ route('admin.submissions.index') }}" class="small">Monitor all</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr><th>User</th><th>Challenge</th><th>Result</th><th>Points</th><th>Time</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSubmissions as $submission)
                                <tr>
                                    <td>{{ $submission->user->name ?? 'Deleted user' }}</td>
                                    <td>{{ $submission->challenge->title ?? 'Deleted challenge' }}</td>
                                    <td><span class="badge {{ $submission->is_correct ? 'bg-success text-dark' : 'bg-danger' }}">{{ $submission->is_correct ? 'Correct' : 'Incorrect' }}</span></td>
                                    <td>{{ $submission->points_awarded }}</td>
                                    <td class="text-muted small">{{ $submission->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No submissions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Quick Links</div>
                <div class="card-body d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.challenges.index') }}" class="btn btn-outline-success btn-sm">Challenge Management</a>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-success btn-sm">User Management</a>
                    <a href="{{ route('admin.submissions.index') }}" class="btn btn-outline-success btn-sm">Submission Monitoring</a>
                    <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-success btn-sm">Announcements</a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-success btn-sm">Audit Logs</a>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Recent Activity</div>
                <div class="list-group list-group-flush">
                    @forelse ($recentActivity as $log)
                        <div class="list-group-item bg-transparent border-secondary">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="small fw-semibold">{{ $log->action }}</span>
                                <span class="text-muted small">{{ $log->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="text-muted small">{{ $log->user->name ?? 'System' }}</div>
                        </div>
                    @empty
                        <div class="p-3 text-muted small">No activity recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
