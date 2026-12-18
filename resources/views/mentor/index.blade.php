@extends('layouts.app')

@section('title', 'Mentor Area')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Mentor Area</h1>
        <p class="text-muted mb-0">Preview published and unpublished challenges and follow recent community discussion.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">All Challenges</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Challenge</th>
                                <th>Status</th>
                                <th>Completions</th>
                                <th>Comments</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($challenges as $challenge)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $challenge->title }}</div>
                                        <div class="text-muted small">{{ $challenge->category }} &middot; {{ ucfirst($challenge->difficulty) }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $challenge->is_active ? 'bg-success text-dark' : 'bg-secondary' }}">
                                            {{ $challenge->is_active ? 'Published' : 'Draft' }}
                                        </span>
                                    </td>
                                    <td>{{ $challenge->completions_count }}</td>
                                    <td>{{ $challenge->discussions_count }}</td>
                                    <td><a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success">Preview</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Recent Discussion</div>
                <div class="card-body">
                    @forelse ($discussions as $discussion)
                        <div class="mb-3 {{ $loop->last ? 'mb-0' : 'border-bottom border-secondary pb-3' }}">
                            <div class="small text-muted mb-1">
                                {{ $discussion->user->name ?? 'Deleted user' }} on
                                @if ($discussion->challenge)
                                    <a href="{{ route('challenges.show', $discussion->challenge->slug) }}">{{ $discussion->challenge->title }}</a>
                                @endif
                            </div>
                            <p class="small mb-0 pre-line">{{ \Illuminate\Support\Str::limit($discussion->body, 180) }}</p>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No discussion activity yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
