@extends('layouts.app')

@section('title', 'Edit Challenge')

@section('content')
    <x-page-header eyebrow="Admin Content" title="Edit Challenge" subtitle="{{ $challenge->title }}">
        <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-outline-success">
            <x-icon name="eye" /> Preview Challenge
        </a>
        <a href="{{ route('admin.challenges.index') }}" class="btn btn-outline-secondary">
            <x-icon name="arrow-left" /> Back to Challenges
        </a>
    </x-page-header>

    @include('admin.challenges._form')

    <div class="row g-4 mt-4">
        <div class="col-lg-7">
            <div class="card overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="lightbulb" /> Hints</span>
                    <span class="count-pill">{{ $challenge->hints->count() }}</span>
                </div>
                <div class="card-body">
                    @forelse ($challenge->hints as $hint)
                        <div class="d-flex justify-content-between align-items-start gap-3 {{ $loop->last ? '' : 'border-bottom border-secondary pb-3 mb-3' }}">
                            <div>
                                <div class="mb-2"><span class="badge badge-category">Position {{ $hint->position }}</span></div>
                                <div class="pre-line">{{ $hint->content }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.hints.destroy', [$challenge, $hint]) }}" onsubmit="return confirm('Remove this hint?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <x-icon name="trash" /> Remove
                                </button>
                            </form>
                        </div>
                    @empty
                        <x-empty-state icon="lightbulb" title="No hints added yet" message="Add a hint to guide learners without giving away the answer." />
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="plus" /> Add Hint
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.hints.store', $challenge) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="hint_content" class="form-label">Hint content</label>
                            <textarea id="hint_content" name="content" rows="3" class="form-control" placeholder="Give a nudge without revealing the flag." required maxlength="1000">{{ old('content') }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label for="hint_position" class="form-label">Position</label>
                            <input id="hint_position" type="number" name="position" min="0" max="100" value="{{ old('position', $challenge->hints->count() + 1) }}" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-success">
                            <x-icon name="plus" /> Add Hint
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
