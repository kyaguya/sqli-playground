@props(['challenge', 'completed' => false, 'action' => 'Open Challenge'])

<article {{ $attributes->merge(['class' => 'card challenge-card h-100']) }}>
    <div class="card-body d-flex flex-column">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
            <div class="badge-row">
                <span class="badge badge-category">{{ $challenge->category }}</span>
                <span class="badge badge-{{ $challenge->difficulty }}">{{ ucfirst($challenge->difficulty) }}</span>
            </div>
            <span class="challenge-points"><x-icon name="sparkles" />{{ $challenge->points }} pts</span>
        </div>

        <h2 class="challenge-title">{{ $challenge->title }}</h2>
        <p class="challenge-desc">{{ \Illuminate\Support\Str::limit($challenge->description, 160) }}</p>

        <div class="challenge-footer mt-auto">
            @if ($completed)
                <span class="badge bg-success"><x-icon name="check" /> Completed</span>
            @else
                <span class="challenge-footnote">Self-paced lab</span>
            @endif
            <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success">
                {{ $completed ? 'Review' : $action }}
                <x-icon name="arrow-right" />
            </a>
        </div>
    </div>
</article>
