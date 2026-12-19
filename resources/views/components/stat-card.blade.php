@props(['label', 'value', 'icon' => 'activity', 'tone' => 'cyan', 'hint' => null])

<div {{ $attributes->merge(['class' => "card stat-card h-100 tone-{$tone}"]) }}>
    <div class="card-body">
        <div class="stat-top">
            <span class="stat-label">{{ $label }}</span>
            <span class="stat-icon"><x-icon :name="$icon" /></span>
        </div>
        <div class="stat-value">{{ $value }}</div>
        @if ($hint)
            <div class="stat-hint">{{ $hint }}</div>
        @endif
    </div>
</div>
