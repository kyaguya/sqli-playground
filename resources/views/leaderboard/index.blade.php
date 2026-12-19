@extends('layouts.app')

@section('title', 'Leaderboard')

@section('content')
    <x-page-header eyebrow="Community" title="Leaderboard" subtitle="Ranked by total points earned from completed challenges." />

    <div class="card overflow-hidden">
        @if ($users->isEmpty())
            <x-empty-state icon="trophy" title="No participants yet" message="The leaderboard will populate as learners create accounts and complete challenges." />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 90px">Rank</th>
                            <th>Participant</th>
                            <th>Completed</th>
                            <th class="text-end">Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $index => $user)
                            <tr class="leaderboard-row {{ auth()->id() === $user->id ? 'is-me' : '' }}">
                                <td>
                                    <span class="rank-badge {{ $index < 3 ? 'rank-' . ($index + 1) : '' }}">{{ $index + 1 }}</span>
                                </td>
                                <td>
                                    <div class="leaderboard-name">
                                        <span class="avatar avatar-sm avatar-tone-{{ ($index % 3) + 1 }}">
                                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <span class="fw-semibold">{{ $user->name }}</span>
                                            @if ($user->isAdmin())
                                                <span class="badge badge-category ms-1">Admin</span>
                                            @elseif ($user->isMentor())
                                                <span class="badge badge-category ms-1">Mentor</span>
                                            @endif
                                            @if (auth()->id() === $user->id)
                                                <span class="text-muted small ms-1">(you)</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $user->completed_count }}</td>
                                <td class="text-end">
                                    <span class="fw-semibold text-success">{{ (int) $user->total_points }}</span>
                                    <span class="text-muted small">pts</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
