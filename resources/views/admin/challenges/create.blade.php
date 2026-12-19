@extends('layouts.app')

@section('title', 'Create Challenge')

@section('content')
    <x-page-header eyebrow="Admin Content" title="Create Challenge" subtitle="Add a new educational challenge. Drafts remain hidden from participants until published.">
        <a href="{{ route('admin.challenges.index') }}" class="btn btn-outline-secondary">
            <x-icon name="arrow-left" /> Back to Challenges
        </a>
    </x-page-header>

    @include('admin.challenges._form')
@endsection
