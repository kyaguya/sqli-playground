@extends('layouts.app')

@section('title', 'Challenge Management')

@section('content')
    <x-page-header eyebrow="Content" title="Challenge Management" subtitle="Create, edit, publish, and unpublish educational challenges.">
        <a href="{{ route('admin.challenges.create') }}" class="btn btn-success">
            <x-icon name="plus" /> New Challenge
        </a>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <span class="d-inline-flex align-items-center gap-2"><x-icon name="book-open" /> All Challenges</span>
            <span class="count-pill">{{ $challenges->count() }} total</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Difficulty</th>
                        <th>Points</th>
                        <th>Status</th>
                        <th>Completions</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($challenges as $challenge)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $challenge->title }}</div>
                                <div class="text-muted small">{{ $challenge->slug }}</div>
                            </td>
                            <td>{{ $challenge->category }}</td>
                            <td><span class="badge badge-{{ $challenge->difficulty }}">{{ ucfirst($challenge->difficulty) }}</span></td>
                            <td class="fw-semibold">{{ $challenge->points }}</td>
                            <td>
                                <span class="badge {{ $challenge->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $challenge->is_active ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td>{{ $challenge->completions_count }}</td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-secondary">
                                        <x-icon name="eye" /> Preview
                                    </a>
                                    <a href="{{ route('admin.challenges.edit', $challenge) }}" class="btn btn-sm btn-outline-success">
                                        <x-icon name="edit" /> Edit
                                    </a>
                                    @if ($challenge->is_active)
                                        <form method="POST" action="{{ route('admin.challenges.unpublish', $challenge) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-warning">Unpublish</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.challenges.publish', $challenge) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-success">Publish</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.challenges.destroy', $challenge) }}" onsubmit="return confirm('Delete this challenge and all related data?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <x-icon name="trash" /> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state icon="book-open" title="No challenges yet" message="Create your first educational challenge to get started.">
                                    <a href="{{ route('admin.challenges.create') }}" class="btn btn-sm btn-success">
                                        <x-icon name="plus" /> New Challenge
                                    </a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
