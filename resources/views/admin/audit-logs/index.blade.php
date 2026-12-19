@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
    <x-page-header eyebrow="Administration" title="Audit Logs" subtitle="Security-relevant events recorded by the platform.">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            <x-icon name="arrow-left" /> Admin Dashboard
        </a>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <span class="d-inline-flex align-items-center gap-2"><x-icon name="history" /> Recorded Events</span>
            <span class="count-pill">{{ $logs->total() }} entries</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Subject</th>
                        <th>Details</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-muted small text-nowrap">{{ $log->created_at->format('M j, Y H:i:s') }}</td>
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
                            <td class="text-muted small text-nowrap">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state icon="history" title="No audit log entries" message="Security-relevant platform events will be recorded here." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer">{{ $logs->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
