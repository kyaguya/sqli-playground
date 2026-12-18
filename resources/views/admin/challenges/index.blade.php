@extends('layouts.app')

@section('title', 'Challenge Management')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Challenge Management</h1>
            <p class="text-muted mb-0">Create, edit, publish, and unpublish educational challenges.</p>
        </div>
        <a href="{{ route('admin.challenges.create') }}" class="btn btn-success">New Challenge</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Title</th><th>Category</th><th>Difficulty</th><th>Points</th><th>Status</th><th>Completions</th><th class="text-end">Actions</th></tr>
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
                            <td>{{ $challenge->points }}</td>
                            <td>
                                <span class="badge {{ $challenge->is_active ? 'bg-success text-dark' : 'bg-secondary' }}">
                                    {{ $challenge->is_active ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td>{{ $challenge->completions_count }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success">Preview</a>
                                    <a href="{{ route('admin.challenges.edit', $challenge) }}" class="btn btn-sm btn-outline-success">Edit</a>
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
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">No challenges yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
