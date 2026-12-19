@props(['eyebrow', 'title', 'subtitle' => null])

<div class="auth-shell">
    <div class="card auth-card">
        <aside class="auth-aside">
            <div>
                <span class="hero-badge"><x-icon name="shield-check" /> Defense-first learning</span>
                <h2>Learn SQL injection by understanding the defense.</h2>
                <p>Practice recognizing unsafe queries, analyze real code patterns, and master parameterized queries in a safe, isolated playground.</p>
            </div>

            <ul class="auth-perks">
                <li><x-icon name="check" /> Guided, self-paced challenges with progressive hints</li>
                <li><x-icon name="check" /> Server-side flag verification and transparent scoring</li>
                <li><x-icon name="check" /> Educational explanations focused on remediation</li>
            </ul>

            <div class="auth-aside-code" aria-hidden="true">
                <span>$stmt</span> = $pdo-&gt;prepare(<br>
                &nbsp;&nbsp;'SELECT id, name FROM members WHERE name = :name'<br>
                );<br>
                <span>$stmt</span>-&gt;execute(['name' =&gt; $input]);
            </div>
        </aside>

        <div class="auth-main">
            <span class="eyebrow">{{ $eyebrow }}</span>
            <h1 class="auth-title">{{ $title }}</h1>
            @if ($subtitle)
                <p class="auth-subtitle">{{ $subtitle }}</p>
            @endif

            {{ $slot }}
        </div>
    </div>
</div>
