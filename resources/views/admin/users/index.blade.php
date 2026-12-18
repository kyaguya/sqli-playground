@extends('layouts.app')

@section('title', 'User Management')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">User Management</h1>
            <p class="text-muted mb-0">Review accounts and manage role assignments.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-success">Admin Dashboard</a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="card mb-4">
        <div class="card-body d-flex flex-column flex-md-row gap-2">
            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search by name or email">
            <button type="submit" class="btn btn-success">Search</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-success">Clear</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Completed</th><th>Role</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="fw-semibold">{{ $user->name }}</td>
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
                                    <button type="submit" class="btn btn-sm btn-outline-danger" @disabled(auth()->id() === $user->id)>Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-footer">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
