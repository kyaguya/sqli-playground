@extends('layouts.app')

@section('title', 'Challenges')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Educational Challenges</h1>
            <p class="text-muted mb-0">Read the material, analyze the query, and submit the flag to earn points.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('challenges.index') }}" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="difficulty" class="form-label">Difficulty</label>
                    <select id="difficulty" name="difficulty" class="form-select">
                        <option value="">All difficulties</option>
                        @foreach (['beginner', 'intermediate', 'advanced'] as $level)
                            <option value="{{ $level }}" @selected($selectedDifficulty === $level)>{{ ucfirst($level) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="category" class="form-label">Category</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                    <a href="{{ route('challenges.index') }}" class="btn btn-outline-success">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <div class="row g-3">
        @forelse ($challenges as $challenge)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge badge-category">{{ $challenge->category }}</span>
                            <span class="badge badge-{{ $challenge->difficulty }}">{{ ucfirst($challenge->difficulty) }}</span>
                            @if (in_array($challenge->id, $completedIds, true))
                                <span class="badge bg-success text-dark">Completed</span>
                            @endif
                        </div>
                        <h2 class="h5">{{ $challenge->title }}</h2>
                        <p class="text-muted small flex-grow-1">{{ \Illuminate\Support\Str::limit($challenge->description, 160) }}</p>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="fw-semibold text-success">{{ $challenge->points }} pts</span>
                            <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success">
                                {{ in_array($challenge->id, $completedIds, true) ? 'Review' : 'Open Challenge' }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card"><div class="card-body text-muted">No challenges match your filters.</div></div>
            </div>
        @endforelse
    </div>
@endsection
