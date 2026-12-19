@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
    <x-page-header eyebrow="Admin Console" title="Administration" subtitle="Monitor the platform, manage users, and curate educational challenges.">
        <a href="{{ route('admin.challenges.create') }}" class="btn btn-success">
            <x-icon name="plus" /> New Challenge
        </a>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <x-stat-card label="Users" :value="$stats['total_users']" icon="users" tone="cyan" />
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <x-stat-card label="Challenges" :value="$stats['total_challenges']" icon="book-open" tone="violet" />
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <x-stat-card label="Active" :value="$stats['active_challenges']" icon="zap" tone="emerald" />
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <x-stat-card label="Drafts" :value="$stats['inactive_challenges']" icon="file-text" tone="amber" />
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <x-stat-card label="Submissions" :value="$stats['total_submissions']" icon="flag" tone="cyan" />
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <x-stat-card label="Correct" :value="$stats['correct_submissions']" icon="check-circle" tone="emerald" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4 overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="history" /> Recent Submissions</span>
                    <a href="{{ route('admin.submissions.index') }}" class="section-link">Monitor all <x-icon name="arrow-right" /></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Challenge</th>
                                <th>Result</th>
                                <th>Points</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSubmissions as $submission)
                                <tr>
                                    <td class="fw-semibold">{{ $submission->user->name ?? 'Deleted user' }}</td>
                                    <td>{{ $submission->challenge->title ?? 'Deleted challenge' }}</td>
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
                                    <td colspan="5">
                                        <x-empty-state icon="flag" title="No submissions yet" message="Learner flag attempts will appear here." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="zap" /> Quick Links
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <a href="{{ route('admin.challenges.index') }}" class="quick-link">
                                <x-icon name="book-open" /> Challenge Management
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.users.index') }}" class="quick-link">
                                <x-icon name="users" /> User Management
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.submissions.index') }}" class="quick-link">
                                <x-icon name="flag" /> Submission Monitoring
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.announcements.index') }}" class="quick-link">
                                <x-icon name="sparkles" /> Announcements
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('admin.audit-logs.index') }}" class="quick-link">
                                <x-icon name="history" /> Audit Logs
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="activity" /> Recent Activity
                </div>
                <div class="card-body">
                    @forelse ($recentActivity as $log)
                        <div class="activity-item">
                            <span class="activity-dot" aria-hidden="true"></span>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="small fw-semibold"><code>{{ $log->action }}</code></span>
                                    <span class="text-muted small text-nowrap">{{ $log->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="text-muted small mt-1">{{ $log->user->name ?? 'System' }}</div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state icon="activity" title="No activity recorded yet" message="Administrative actions and security events will appear here." />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
