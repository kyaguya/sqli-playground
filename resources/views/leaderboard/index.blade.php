@extends('layouts.app')

@section('title', 'Leaderboard')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Leaderboard</h1>
        <p class="text-muted mb-0">Ranked by total points earned from completed challenges.</p>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px">Rank</th>
                        <th>Participant</th>
                        <th>Completed</th>
                        <th class="text-end">Points</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $index => $user)
                        <tr>
                            <td><span class="rank-badge">{{ $index + 1 }}</span></td>
                            <td>
                                <span class="fw-semibold">{{ $user->name }}</span>
                                @if ($user->isAdmin())
                                    <span class="badge badge-category ms-1">Admin</span>
                                @elseif ($user->isMentor())
                                    <span class="badge badge-category ms-1">Mentor</span>
                                @endif
                                @if (auth()->id() === $user->id)
                                    <span class="text-muted small ms-1">(you)</span>
                                @endif
                            </td>
                            <td>{{ $user->completed_count }}</td>
                            <td class="text-end fw-semibold text-success">{{ (int) $user->total_points }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No participants yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
