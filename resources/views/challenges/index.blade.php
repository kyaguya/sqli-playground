@extends('layouts.app')

@section('title', 'Challenges')

@section('content')
    <x-page-header eyebrow="Challenge Library" title="Educational Challenges" subtitle="Read the material, analyze the query, and submit the flag to earn points." />

    <form method="GET" action="{{ route('challenges.index') }}" class="card filter-card mb-4">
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
                    <button type="submit" class="btn btn-success flex-grow-1">
                        <x-icon name="filter" /> Filter
                    </button>
                    <a href="{{ route('challenges.index') }}" class="btn btn-outline-secondary">
                        <x-icon name="rotate-ccw" /> Reset
                    </a>
                </div>
            </div>
        </div>
    </form>

    <div class="section-head">
        <div>
            <span class="eyebrow mb-1">Explore</span>
            <h2 class="section-title">{{ $challenges->count() }} {{ \Illuminate\Support\Str::plural('challenge', $challenges->count()) }} {{ $challenges->count() === 1 ? 'matches' : 'match' }} your filters</h2>
        </div>
    </div>

    <div class="row g-4">
        @forelse ($challenges as $challenge)
            <div class="col-md-6 col-lg-4">
                <x-challenge-card :challenge="$challenge" :completed="in_array($challenge->id, $completedIds, true)" />
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <x-empty-state icon="search" title="No challenges match your filters" message="Try a different difficulty or category, or reset the filters to see the full library.">
                        <a href="{{ route('challenges.index') }}" class="btn btn-sm btn-outline-success">
                            <x-icon name="rotate-ccw" /> Reset filters
                        </a>
                    </x-empty-state>
                </div>
            </div>
        @endforelse
    </div>
@endsection
