@extends('layouts.app')

@section('title', $challenge->title)

@section('content')
    <div class="mb-3">
        <a href="{{ route('challenges.index') }}" class="back-link">
            <x-icon name="arrow-left" /> Back to challenges
        </a>
    </div>

    @if (! $challenge->is_active)
        <div class="alert alert-warning app-alert">
            <x-icon name="alert-triangle" class="alert-icon" />
            <div>This challenge is currently unpublished. Only administrators and mentors can preview it.</div>
        </div>
    @endif

    @if (session('submission_result'))
        @php
            $result = session('submission_result');
            $resultClass = match ($result['status']) {
                'correct' => 'alert-success',
                'inactive' => 'alert-warning',
                'incorrect' => 'alert-danger',
                default => 'alert-info',
            };
            $resultIcon = match ($result['status']) {
                'correct' => 'check-circle',
                'inactive' => 'alert-triangle',
                'incorrect' => 'alert-circle',
                default => 'info',
            };
            $resultTitle = match ($result['status']) {
                'correct' => 'Flag accepted',
                'duplicate' => 'Already completed',
                'incorrect' => 'Not quite',
                'inactive' => 'Challenge unavailable',
                default => 'Submission result',
            };
        @endphp
        <div class="alert {{ $resultClass }} app-alert" role="alert">
            <x-icon :name="$resultIcon" class="alert-icon" />
            <div>
                <strong class="d-block">{{ $resultTitle }}</strong>
                <span>{{ $result['message'] }}</span>
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card challenge-hero-card mb-4">
                <div class="card-body">
                    <div class="badge-row mb-3">
                        <span class="badge badge-category">{{ $challenge->category }}</span>
                        <span class="badge badge-{{ $challenge->difficulty }}">{{ ucfirst($challenge->difficulty) }}</span>
                        <span class="badge bg-dark"><x-icon name="sparkles" /> {{ $challenge->points }} points</span>
                        @if ($progress)
                            <span class="badge bg-success"><x-icon name="check" /> Completed</span>
                        @endif
                    </div>

                    <h1 class="challenge-hero-title">{{ $challenge->title }}</h1>
                    <p class="challenge-description pre-line">{{ $challenge->description }}</p>

                    <div class="callout">
                        <div class="callout-title"><x-icon name="target" /> Learning Objectives</div>
                        <div class="callout-body pre-line">{{ $challenge->learning_objectives ?: 'Understand and apply the concepts covered in this challenge.' }}</div>
                    </div>

                    <div class="instruction-label"><x-icon name="terminal" /> Instructions</div>
                    <div class="instruction-box pre-line">{{ $challenge->instructions }}</div>
                </div>
            </div>

            @if ($challenge->educational_explanation)
                <div class="card lesson-card mb-4">
                    <div class="card-body">
                        <span class="icon-tile tone-cyan"><x-icon name="graduation-cap" /></span>
                        <div>
                            <div class="lesson-label">Educational Explanation</div>
                            <div class="lesson-body pre-line">{{ $challenge->educational_explanation }}</div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($challenge->defensive_explanation)
                <div class="card lesson-card mb-4">
                    <div class="card-body">
                        <span class="icon-tile tone-emerald"><x-icon name="shield-check" /></span>
                        <div>
                            <div class="lesson-label">Defensive Explanation</div>
                            <div class="lesson-body pre-line">{{ $challenge->defensive_explanation }}</div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($challenge->remediation_guidance)
                <div class="card lesson-card mb-4">
                    <div class="card-body">
                        <span class="icon-tile tone-amber"><x-icon name="target" /></span>
                        <div>
                            <div class="lesson-label">Remediation Guidance</div>
                            <div class="lesson-body pre-line">{{ $challenge->remediation_guidance }}</div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card" id="discussion">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="message-square" /> Discussion</span>
                    <span class="count-pill">{{ $challenge->discussions->count() }}</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('discussions.store', $challenge) }}" class="mb-4">
                        @csrf
                        <label for="body" class="form-label">Share a learning insight or ask a question</label>
                        <textarea id="body" name="body" rows="3" class="form-control @error('body') is-invalid @enderror" placeholder="What did you notice about the query?" required maxlength="2000">{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <span class="text-muted small">Keep discussion focused on the learning objective.</span>
                            <button type="submit" class="btn btn-sm btn-success">
                                <x-icon name="send" /> Post Comment
                            </button>
                        </div>
                    </form>

                    @forelse ($challenge->discussions as $discussion)
                        <div class="discussion-item" id="discussion-{{ $discussion->id }}">
                            <div class="discussion-head">
                                <div class="discussion-author">
                                    <span class="avatar avatar-sm avatar-tone-{{ ($loop->index % 3) + 1 }}">
                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($discussion->user->name ?? 'D', 0, 1)) }}
                                    </span>
                                    <div>
                                        <div class="discussion-name">{{ $discussion->user->name ?? 'Deleted user' }}</div>
                                        <div class="text-muted small">{{ $discussion->created_at->diffForHumans() }}</div>
                                    </div>
                                </div>
                                @if (auth()->id() === $discussion->user_id || auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('discussions.destroy', $discussion) }}" onsubmit="return confirm('Delete this comment?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <x-icon name="trash" /> Delete
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <p class="discussion-body pre-line">{{ $discussion->body }}</p>
                        </div>
                    @empty
                        <x-empty-state icon="message-square" title="No comments yet" message="Be the first to discuss this challenge and share a learning insight." />
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card submit-card mb-4">
                <div class="card-header"><x-icon name="flag" /> Submit Flag</div>
                <div class="card-body">
                    @if ($progress)
                        <div class="alert alert-success">
                            <x-icon name="check-circle" class="alert-icon" />
                            <div>Completed with {{ $progress->points_awarded }} points on {{ $progress->completed_at?->format('M j, Y') }}.</div>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('submissions.store', $challenge) }}">
                        @csrf
                        <label for="flag" class="form-label">Flag</label>
                        <input id="flag" type="text" name="flag" class="form-control @error('flag') is-invalid @enderror" placeholder="flag{...}" required autocomplete="off" spellcheck="false">
                        @error('flag')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-success w-100 mt-3">
                            <x-icon name="send" /> Submit Flag
                        </button>
                        <p class="form-text mt-2 mb-0">Flag verification happens on the server. Submissions are rate limited.</p>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="lightbulb" /> Hints</span>
                    <span class="count-pill">{{ $challenge->hints->count() }}</span>
                </div>
                <div class="card-body">
                    @forelse ($challenge->hints as $hint)
                        <div class="hint-item">
                            @if (in_array($hint->id, $revealedHintIds, true))
                                <div class="hint-title"><x-icon name="lightbulb" /> Hint {{ $loop->iteration }}</div>
                                <p class="hint-content pre-line">{{ $hint->content }}</p>
                            @else
                                <form method="POST" action="{{ route('challenges.hints.reveal', [$challenge, $hint]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success w-100">
                                        <x-icon name="lock" /> Reveal Hint {{ $loop->iteration }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No hints provided for this challenge.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header d-inline-flex align-items-center gap-2 w-100"><x-icon name="info" /> Challenge Info</div>
                <div class="card-body">
                    <div class="meta-row">
                        <span class="meta-label">Category</span>
                        <span class="meta-value">{{ $challenge->category }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Difficulty</span>
                        <span class="meta-value">{{ ucfirst($challenge->difficulty) }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Points</span>
                        <span class="meta-value">{{ $challenge->points }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
