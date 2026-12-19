@extends('layouts.app')

@section('title', 'Announcements')

@section('content')
    <x-page-header eyebrow="Admin Content" title="Announcements" subtitle="Publish short updates for participants on their dashboard.">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            <x-icon name="arrow-left" /> Admin Dashboard
        </a>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <x-icon name="plus" /> New Announcement
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.announcements.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input id="title" type="text" name="title" value="{{ old('title') }}" class="form-control" placeholder="e.g. New challenge released" required maxlength="150">
                        </div>
                        <div class="mb-3">
                            <label for="body" class="form-label">Message</label>
                            <textarea id="body" name="body" rows="4" class="form-control" placeholder="Share a concise update with participants." required maxlength="5000">{{ old('body') }}</textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input type="hidden" name="is_published" value="0">
                            <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" checked>
                            <label class="form-check-label" for="is_published">Visible to participants</label>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <x-icon name="send" /> Create Announcement
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="d-inline-flex align-items-center gap-2"><x-icon name="message-square" /> All Announcements</span>
                    <span class="count-pill">{{ $announcements->count() }}</span>
                </div>
                <div class="card-body">
                    @forelse ($announcements as $announcement)
                        <div class="feed-item {{ $loop->last ? 'mb-0 pb-0 border-0' : '' }}">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-2 mb-2">
                                <div>
                                    <h2 class="h6 fw-semibold mb-1">{{ $announcement->title }}</h2>
                                    <div class="text-muted small d-flex flex-wrap align-items-center gap-1">
                                        <span>{{ $announcement->author->name ?? 'System' }}</span>
                                        <span>&middot;</span>
                                        <span>{{ $announcement->created_at->format('M j, Y H:i') }}</span>
                                        <span class="badge {{ $announcement->is_published ? 'bg-success' : 'bg-secondary' }} ms-1">{{ $announcement->is_published ? 'Published' : 'Hidden' }}</span>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-1 flex-shrink-0">
                                    <form method="POST" action="{{ route('admin.announcements.toggle', $announcement) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success">{{ $announcement->is_published ? 'Hide' : 'Publish' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" onsubmit="return confirm('Delete this announcement?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </div>
                            <p class="feed-body pre-line mb-0">{{ $announcement->body }}</p>
                        </div>
                    @empty
                        <x-empty-state icon="message-square" title="No announcements yet" message="Publish an update to share news with participants on their dashboard." />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
