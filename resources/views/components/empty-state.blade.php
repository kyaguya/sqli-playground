@props(['icon' => 'inbox', 'title', 'message' => null])

<div class="empty-state">
    <span class="empty-icon"><x-icon :name="$icon" /></span>
    <h2 class="empty-title">{{ $title }}</h2>
    @if ($message)
        <p class="empty-text">{{ $message }}</p>
    @endif
    {{ $slot }}
</div>
