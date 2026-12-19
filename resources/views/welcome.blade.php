@extends('layouts.app')

@section('title', 'Community SQLi Playground')

@section('content')
    <section class="hero">
        <div class="row align-items-center g-4 g-lg-5 hero-content">
            <div class="col-lg-7">
                <span class="hero-badge"><x-icon name="shield-check" /> Educational Security Platform</span>
                <h1 class="hero-title">Learn SQL injection by understanding the <span class="text-gradient">defense.</span></h1>
                <p class="hero-lead">
                    Practice recognizing unsafe queries, submit educational flags, and study parameterized query patterns in a safe, isolated playground.
                </p>
                <div class="hero-actions">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-success px-4">
                            Go to Dashboard <x-icon name="arrow-right" />
                        </a>
                        <a href="{{ route('challenges.index') }}" class="btn btn-outline-success px-4">
                            <x-icon name="book-open" /> Browse Challenges
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-success px-4">
                            Create Account <x-icon name="arrow-right" />
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-outline-success px-4">
                            <x-icon name="log-in" /> Log In
                        </a>
                    @endauth
                </div>
                <div class="hero-metrics">
                    <div>
                        <div class="metric-value">Hands-on</div>
                        <div class="metric-label">Guided challenges</div>
                    </div>
                    <div>
                        <div class="metric-value">Server-side</div>
                        <div class="metric-label">Flag verification</div>
                    </div>
                    <div>
                        <div class="metric-value">Isolated</div>
                        <div class="metric-label">Dummy lab databases</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="code-window">
                    <div class="code-window-header">
                        <span class="code-dots" aria-hidden="true">
                            <span class="code-dot"></span>
                            <span class="code-dot"></span>
                            <span class="code-dot"></span>
                        </span>
                        <span class="code-filename">safe-query.php</span>
                        <span class="badge bg-success ms-auto"><x-icon name="shield-check" /> Secure pattern</span>
                    </div>
                    <pre><code><span class="tok-var">$stmt</span> = <span class="tok-var">$pdo</span>-&gt;<span class="tok-fn">prepare</span>(
    <span class="tok-str">'SELECT id, name FROM members WHERE name = :name'</span>
);
<span class="tok-var">$stmt</span>-&gt;<span class="tok-fn">execute</span>([<span class="tok-str">'name'</span> =&gt; <span class="tok-var">$input</span>]);</code></pre>
                </div>
                <p class="hero-code-note mb-0">
                    <x-icon name="check-circle" />
                    <span>Prepared statements separate SQL structure from user data, so input is always treated as a value.</span>
                </p>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <div class="section-head">
            <div>
                <span class="eyebrow">Built for defenders</span>
                <h2 class="section-title">A guided path from query review to remediation</h2>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-card-top">
                        <span class="icon-tile"><x-icon name="target" /></span>
                        <span class="feature-index">01</span>
                    </div>
                    <h2>Interactive Challenges</h2>
                    <p>Work through five guided challenges covering SQL fundamentals, injection concepts, query analysis, and remediation.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-card-top">
                        <span class="icon-tile"><x-icon name="award" /></span>
                        <span class="feature-index">02</span>
                    </div>
                    <h2>Server-Side Scoring</h2>
                    <p>Flags are verified on the server with cryptographic hashing. Points are awarded once per completed challenge.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-card-top">
                        <span class="icon-tile"><x-icon name="server" /></span>
                        <span class="feature-index">03</span>
                    </div>
                    <h2>Isolated Labs</h2>
                    <p>Vulnerable and secure lab examples ship separately with dummy databases, internal networks, and no public lab ports.</p>
                </div>
            </div>
        </div>
    </section>

    @if ($featured->isNotEmpty())
        <section class="mb-5">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Start here</span>
                    <h2 class="section-title">Featured Challenges</h2>
                </div>
                <a href="{{ route('challenges.index') }}" class="section-link">
                    View all challenges <x-icon name="arrow-right" />
                </a>
            </div>
            <div class="row g-3">
                @foreach ($featured as $challenge)
                    <div class="col-md-6 col-lg-4">
                        <x-challenge-card :challenge="$challenge" action="Explore Lab" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="cta-band">
        <div>
            @auth
                <h2>Continue your defense-first training</h2>
                <p>Pick up where you left off, review completed labs, and climb the leaderboard.</p>
            @else
                <h2>Start your defense-first practice</h2>
                <p>Create an account to track progress, earn points, and learn how to spot and fix unsafe SQL.</p>
            @endauth
        </div>
        <div class="d-flex flex-wrap gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-success px-4">Go to Dashboard <x-icon name="arrow-right" /></a>
                <a href="{{ route('challenges.index') }}" class="btn btn-outline-success px-4">Browse Challenges</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-success px-4">Create Account <x-icon name="arrow-right" /></a>
                <a href="{{ route('login') }}" class="btn btn-outline-success px-4">Log In</a>
            @endauth
        </div>
    </section>
@endsection
