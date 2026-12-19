@extends('layouts.app')

@section('title', 'User Management')

@section('content')
    <x-page-header eyebrow="Administration" title="User Management" subtitle="Review accounts and manage role assignments.">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            <x-icon name="arrow-left" /> Admin Dashboard
        </a>
    </x-page-header>

    <form method="GET" action="{{ route('admin.users.index') }}" class="card filter-card mb-4">
        <div class="card-body">
            <div class="d-flex flex-column flex-md-row gap-2">
                <label for="user-search" class="visually-hidden">Search users</label>
                <input id="user-search" type="text" name="search" value="{{ $search }}" class="form-control flex-grow-1" placeholder="Search by name or email">
                <button type="submit" class="btn btn-success">
                    <x-icon name="search" /> Search
                </button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                    <x-icon name="rotate-ccw" /> Clear
                </a>
            </div>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <span class="d-inline-flex align-items-center gap-2"><x-icon name="users" /> Accounts</span>
            <span class="count-pill">{{ $users->total() }} total</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Completed</th>
                        <th>Role</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-sm avatar-tone-{{ ($loop->index % 3) + 1 }}">
                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                                    </span>
                                    <span class="fw-semibold">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="text-muted small">{{ $user->email }}</td>
                            <td>{{ $user->completed_count }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.users.role', $user) }}" class="d-flex gap-2 align-items-center">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="form-select form-select-sm" style="width: auto" aria-label="Role for {{ $user->name }}">
                                        @foreach (\App\Models\User::ROLES as $role)
                                            <option value="{{ $role }}" @selected($user->role === $role)>{{ ucfirst($role) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-success">Update</button>
                                </form>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" @disabled(auth()->id() === $user->id)>
                                        <x-icon name="trash" /> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="users" title="No users found" message="Try a different name or email, or clear the search to see all accounts.">
                                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">Clear search</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-footer">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
