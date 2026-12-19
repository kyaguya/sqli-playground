@extends('layouts.app')

@section('title', 'Mentor Area')

@section('content')
    <x-page-header eyebrow="Mentor Area" title="Mentor Area" subtitle="Preview published and unpublished challenges and follow recent community discussion." />

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="book-open" /> All Challenges</span>
                    <span class="count-pill">{{ $challenges->count() }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Challenge</th>
                                <th>Status</th>
                                <th>Completions</th>
                                <th>Comments</th>
                                <th class="text-end"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($challenges as $challenge)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $challenge->title }}</div>
                                        <div class="text-muted small">{{ $challenge->category }} &middot; {{ ucfirst($challenge->difficulty) }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $challenge->is_active ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $challenge->is_active ? 'Published' : 'Draft' }}
                                        </span>
                                    </td>
                                    <td>{{ $challenge->completions_count }}</td>
                                    <td>{{ $challenge->discussions_count }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success">
                                            <x-icon name="eye" /> Preview
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <x-empty-state icon="book-open" title="No challenges yet" message="Challenges created by administrators will appear here." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="message-square" /> Recent Discussion</span>
                    <span class="count-pill">{{ $discussions->count() }}</span>
                </div>
                <div class="card-body">
                    @forelse ($discussions as $discussion)
                        <div class="feed-item">
                            <div class="d-flex align-items-start gap-2 mb-2">
                                <span class="avatar avatar-sm avatar-tone-{{ ($loop->index % 3) + 1 }}">
                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($discussion->user->name ?? 'D', 0, 1)) }}
                                </span>
                                <div class="feed-meta">
                                    <span class="discussion-name">{{ $discussion->user->name ?? 'Deleted user' }}</span> on
                                    @if ($discussion->challenge)
                                        <a href="{{ route('challenges.show', $discussion->challenge->slug) }}">{{ $discussion->challenge->title }}</a>
                                    @else
                                        <span class="text-muted">a removed challenge</span>
                                    @endif
                                </div>
                            </div>
                            <p class="feed-body pre-line">{{ \Illuminate\Support\Str::limit($discussion->body, 180) }}</p>
                        </div>
                    @empty
                        <x-empty-state icon="message-square" title="No discussion activity yet" message="Recent learner comments will appear here." />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
