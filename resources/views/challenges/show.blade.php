@extends('layouts.app')

@section('title', $challenge->title)

@section('content')
    <div class="mb-3">
        <a href="{{ route('challenges.index') }}" class="small">&larr; Back to challenges</a>
    </div>

    @if (! $challenge->is_active)
        <div class="alert alert-warning">This challenge is currently unpublished. Only administrators and mentors can preview it.</div>
    @endif

    @if (session('submission_result'))
        @php $result = session('submission_result'); @endphp
        <div class="alert {{ $result['status'] === 'correct' ? 'alert-success' : ($result['status'] === 'incorrect' || $result['status'] === 'inactive' ? 'alert-danger' : 'alert-info') }}" role="alert">
            {{ $result['message'] }}
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge badge-category">{{ $challenge->category }}</span>
                        <span class="badge badge-{{ $challenge->difficulty }}">{{ ucfirst($challenge->difficulty) }}</span>
                        <span class="badge bg-dark border border-secondary">{{ $challenge->points }} points</span>
                        @if ($progress)
                            <span class="badge bg-success text-dark">Completed</span>
                        @endif
                    </div>
                    <h1 class="h3 mb-3">{{ $challenge->title }}</h1>
                    <p class="pre-line">{{ $challenge->description }}</p>

                    <h2 class="h5 mt-4">Learning Objectives</h2>
                    <p class="pre-line text-muted">{{ $challenge->learning_objectives ?: 'Understand and apply the concepts covered in this challenge.' }}</p>

                    <h2 class="h5 mt-4">Instructions</h2>
                    <div class="card bg-dark border-secondary">
                        <div class="card-body pre-line">{{ $challenge->instructions }}</div>
                    </div>
                </div>
            </div>

            @if ($challenge->educational_explanation)
                <div class="card mb-4">
                    <div class="card-header">Educational Explanation</div>
                    <div class="card-body pre-line">{{ $challenge->educational_explanation }}</div>
                </div>
            @endif

            @if ($challenge->defensive_explanation)
                <div class="card mb-4">
                    <div class="card-header">Defensive Explanation</div>
                    <div class="card-body pre-line">{{ $challenge->defensive_explanation }}</div>
                </div>
            @endif

            @if ($challenge->remediation_guidance)
                <div class="card mb-4">
                    <div class="card-header">Remediation Guidance</div>
                    <div class="card-body pre-line">{{ $challenge->remediation_guidance }}</div>
                </div>
            @endif

            <div class="card" id="discussion">
                <div class="card-header">Discussion ({{ $challenge->discussions->count() }})</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('discussions.store', $challenge) }}" class="mb-4">
                        @csrf
                        <label for="body" class="form-label">Share a learning insight or ask a question</label>
                        <textarea id="body" name="body" rows="3" class="form-control @error('body') is-invalid @enderror" required maxlength="2000">{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-sm btn-success mt-2">Post Comment</button>
                    </form>

                    @forelse ($challenge->discussions as $discussion)
                        <div class="border-top border-secondary py-3" id="discussion-{{ $discussion->id }}">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <strong>{{ $discussion->user->name ?? 'Deleted user' }}</strong>
                                    <span class="text-muted small ms-2">{{ $discussion->created_at->diffForHumans() }}</span>
                                </div>
                                @if (auth()->id() === $discussion->user_id || auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('discussions.destroy', $discussion) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @endif
                            </div>
                            <p class="mb-0 mt-2 pre-line">{{ $discussion->body }}</p>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No comments yet. Be the first to discuss this challenge.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">Submit Flag</div>
                <div class="card-body">
                    @if ($progress)
                        <div class="alert alert-success mb-3">
                            Completed with {{ $progress->points_awarded }} points on {{ $progress->completed_at?->format('M j, Y') }}.
                        </div>
                    @endif
                    <form method="POST" action="{{ route('submissions.store', $challenge) }}">
                        @csrf
                        <label for="flag" class="form-label">Flag</label>
                        <input id="flag" type="text" name="flag" class="form-control @error('flag') is-invalid @enderror" placeholder="flag{...}" required autocomplete="off" spellcheck="false">
                        @error('flag')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-success w-100 mt-3">Submit Flag</button>
                        <p class="form-text mt-2 mb-0">Flag verification happens on the server. Submissions are rate limited.</p>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">Hints ({{ $challenge->hints->count() }})</div>
                <div class="card-body">
                    @forelse ($challenge->hints as $hint)
                        <div class="mb-3 {{ $loop->last ? 'mb-0' : 'border-bottom border-secondary pb-3' }}">
                            @if (in_array($hint->id, $revealedHintIds, true))
                                <div class="d-flex justify-content-between mb-1">
                                    <strong class="small">Hint {{ $loop->iteration }}</strong>
                                </div>
                                <p class="small mb-0 pre-line">{{ $hint->content }}</p>
                            @else
                                <form method="POST" action="{{ route('challenges.hints.reveal', [$challenge, $hint]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success w-100">Reveal Hint {{ $loop->iteration }}</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No hints provided for this challenge.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">Challenge Info</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between mb-2"><span class="text-muted">Category</span><span>{{ $challenge->category }}</span></div>
                    <div class="d-flex justify-content-between mb-2"><span class="text-muted">Difficulty</span><span>{{ ucfirst($challenge->difficulty) }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Points</span><span>{{ $challenge->points }}</span></div>
                </div>
            </div>
        </div>
    </div>
@endsection
