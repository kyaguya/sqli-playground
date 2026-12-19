@props(['eyebrow' => null, 'title', 'subtitle' => null])

<div class="page-header">
    <div class="page-header-copy">
        @if ($eyebrow)
            <span class="eyebrow">{{ $eyebrow }}</span>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    @if (! $slot->isEmpty())
        <div class="page-header-actions">
            {{ $slot }}
        </div>
    @endif
</div>
