@extends('layouts.app')

@section('title', 'Create Challenge')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Create Challenge</h1>
        <p class="text-muted mb-0">Add a new educational challenge. Drafts remain hidden from participants until published.</p>
    </div>

    @include('admin.challenges._form')
@endsection
