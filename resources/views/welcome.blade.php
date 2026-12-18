@extends('layouts.app')

@section('title', 'Community SQLi Playground')

@section('content')
    <section class="hero p-4 p-lg-5 mb-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge badge-category mb-3">Educational Security Platform</span>
                <h1 class="display-5 fw-bold mb-3">Learn SQL injection by understanding the defense.</h1>
                <p class="lead text-muted mb-4">
                    Practice recognizing unsafe queries, submit educational flags, and study parameterized query patterns in a safe, isolated playground.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-success">Go to Dashboard</a>
                        <a href="{{ route('challenges.index') }}" class="btn btn-outline-success">Browse Challenges</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-success">Create Account</a>
                        <a href="{{ route('login') }}" class="btn btn-outline-success">Log In</a>
                    @endauth
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header">Safe Query Example</div>
                    <div class="card-body">
                        <pre class="mb-0"><code>$stmt = $pdo->prepare(
    'SELECT id, name FROM members WHERE name = :name'
);
$stmt->execute(['name' => $input]);</code></pre>
                        <p class="small text-muted mt-3 mb-0">
                            Prepared statements separate SQL structure from user data.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-4">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h5">Interactive Challenges</h2>
                        <p class="text-muted mb-0">Work through five guided challenges covering SQL fundamentals, injection concepts, query analysis, and remediation.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h5">Server-Side Scoring</h2>
                        <p class="text-muted mb-0">Flags are verified on the server with cryptographic hashing. Points are awarded once per completed challenge.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h5">Isolated Labs</h2>
                        <p class="text-muted mb-0">Vulnerable and secure lab examples ship separately with dummy databases, internal networks, and no public lab ports.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($featured->isNotEmpty())
        <section>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h4 mb-0">Featured Challenges</h2>
                <a href="{{ route('challenges.index') }}">View all</a>
            </div>
            <div class="row g-3">
                @foreach ($featured as $challenge)
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex gap-2 mb-2">
                                    <span class="badge badge-category">{{ $challenge->category }}</span>
                                    <span class="badge badge-{{ $challenge->difficulty }}">{{ ucfirst($challenge->difficulty) }}</span>
                                </div>
                                <h3 class="h5">{{ $challenge->title }}</h3>
                                <p class="text-muted small flex-grow-1">{{ \Illuminate\Support\Str::limit($challenge->description, 130) }}</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted small">{{ $challenge->points }} points</span>
                                    <a href="{{ route('challenges.show', $challenge->slug) }}" class="btn btn-sm btn-outline-success">Open</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
