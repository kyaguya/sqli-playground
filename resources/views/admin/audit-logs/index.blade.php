@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Audit Logs</h1>
            <p class="text-muted mb-0">Security-relevant events recorded by the platform.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-success">Admin Dashboard</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Time</th><th>Actor</th><th>Action</th><th>Subject</th><th>Details</th><th>IP</th></tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-muted small">{{ $log->created_at->format('M j, Y H:i:s') }}</td>
                            <td>{{ $log->user->name ?? 'System' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="text-muted small">
                                @if ($log->subject_type)
                                    {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-muted small">
                                @if ($log->metadata)
                                    {{ \Illuminate\Support\Str::limit(json_encode($log->metadata), 80) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-muted small">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No audit log entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer">{{ $logs->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
