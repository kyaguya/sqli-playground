@extends('layouts.app')

@section('title', 'Edit Challenge')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Edit Challenge</h1>
            <p class="text-muted mb-0">{{ $challenge->title }}</p>
        </div>
        <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success">Preview Challenge</a>
    </div>

    @include('admin.challenges._form')

    <div class="row g-4 mt-1">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Hints ({{ $challenge->hints->count() }})</div>
                <div class="card-body">
                    @forelse ($challenge->hints as $hint)
                        <div class="d-flex justify-content-between align-items-start gap-3 border-bottom border-secondary pb-3 mb-3">
                            <div>
                                <div class="small text-muted mb-1">Position {{ $hint->position }}</div>
                                <div class="pre-line">{{ $hint->content }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.hints.destroy', [$challenge, $hint]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted small">No hints added yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Add Hint</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.hints.store', $challenge) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="hint_content" class="form-label">Hint content</label>
                            <textarea id="hint_content" name="content" rows="3" class="form-control" required maxlength="1000">{{ old('content') }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label for="hint_position" class="form-label">Position</label>
                            <input id="hint_position" type="number" name="position" min="0" max="100" value="{{ old('position', $challenge->hints->count() + 1) }}" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-success">Add Hint</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
