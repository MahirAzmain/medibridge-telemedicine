@extends('layouts.app')

@section('content')
<section class="hero">
    <div class="hero-glow hero-glow-one"></div><div class="hero-glow hero-glow-two"></div>
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="eyebrow"><span class="eyebrow-dot"></span> Care, without the commute</div>
            <h1>Your health deserves <em>unhurried</em> attention.</h1>
            <p class="hero-lead">Talk to trusted doctors from home, pay securely in BDT, and join your private consultation from one simple dashboard.</p>
            <div class="hero-actions">
                <a href="{{ route('doctors.index') }}" class="button button-lg">Find my doctor <x-icon name="arrow" /></a>
                <a href="#how-it-works" class="text-link"><span class="play-dot"><x-icon name="video" /></span> See how it works</a>
            </div>
            <div class="hero-proof">
                <div class="avatar-stack">
                    @foreach($doctors->take(3) as $profile)<img src="{{ $profile->user->avatar_url }}" alt="">@endforeach
                    <span>+2k</span>
                </div>
                <div><div class="stars">★★★★★</div><strong>Trusted clinical network</strong><small>Verified profiles & clear fees</small></div>
            </div>
        </div>
        <div class="hero-visual">
            <div class="visual-orbit orbit-one"></div><div class="visual-orbit orbit-two"></div>
            <div class="consult-card">
                <div class="consult-top"><span class="live-pill"><i></i> Live consultation</span><span class="secure-pill"><x-icon name="lock" /> Private</span></div>
                <div class="doctor-portrait">
                    <img src="{{ $doctors->first()?->user->avatar_url ?? 'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?auto=format&fit=crop&w=900&q=85' }}" alt="Doctor in a video consultation">
                    <div class="call-time">08:42</div>
                    <div class="patient-preview"><span>MR</span><small>You</small></div>
                </div>
                <div class="call-controls"><button><x-icon name="video" /></button><button><x-icon name="user" /></button><button class="hangup"><x-icon name="x" /></button></div>
            </div>
            <div class="floating-card appointment-float"><span class="icon-tile coral"><x-icon name="calendar" /></span><div><small>Next appointment</small><strong>Today, 6:30 PM</strong></div><span class="status-dot"></span></div>
            <div class="floating-card rating-float"><span class="rating-number">4.9</span><div><span class="stars">★★★★★</span><small>Patient rating</small></div></div>
        </div>
    </div>
</section>

<section class="mini-trust">
    <div class="container trust-grid"><div><strong>One</strong><span>connected care journey</span></div><div><strong>24/7</strong><span>booking availability</span></div><div><strong>BDT</strong><span>transparent local pricing</span></div><div><strong>30 min</strong><span>focused consultations</span></div></div>
</section>

<section class="section" id="features">
    <div class="container">
        <div class="section-heading centered"><span class="section-label">Built around real life</span><h2>Everything you need to feel <em>looked after.</em></h2><p>From finding the right clinician to joining the follow-up call, every step stays in one calm, clear place.</p></div>
        <div class="feature-grid">
            <article class="feature-card feature-large feature-video"><div class="feature-icon"><x-icon name="video" /></div><div><span class="mini-label">Face-to-face, from anywhere</span><h3>Google Meet consultations</h3><p>After verified payment, Google Calendar creates the Meet link and emails invitations to both patient and doctor.</p><a href="{{ route('doctors.index') }}">Explore doctors <x-icon name="arrow" /></a></div><div class="feature-art"><span class="pulse-ring"></span><x-icon name="video" /></div></article>
            <article class="feature-card"><div class="feature-icon coral"><x-icon name="calendar" /></div><span class="mini-label">Your time matters</span><h3>Simple online booking</h3><p>Choose a doctor, explain what you need, reserve a time, and keep every update on your dashboard.</p></article>
            <article class="feature-card"><div class="feature-icon gold"><x-icon name="wallet" /></div><span class="mini-label">No surprise fees</span><h3>Local, secure payments</h3><p>Pay in BDT through SSLCOMMERZ. Consultation and platform fees are shown before checkout.</p></article>
            <article class="feature-card feature-wide"><div><div class="feature-icon ink"><x-icon name="shield" /></div><span class="mini-label">Designed for trust</span><h3>Verified doctors. Protected access.</h3><p>Clinical profiles can be reviewed before publication. Payment callbacks are verified server-to-server and Meet links stay behind participant authorization.</p></div><div class="security-list"><span><x-icon name="check" /> Role-based access</span><span><x-icon name="check" /> Payment validation</span><span><x-icon name="check" /> Calendar invitations</span></div></article>
        </div>
    </div>
</section>

<section class="section section-tint" id="doctors">
    <div class="container">
        <div class="section-heading split"><div><span class="section-label">People who listen</span><h2>Meet doctors who make care feel <em>human.</em></h2></div><a href="{{ route('doctors.index') }}" class="button button-ghost">Browse all doctors <x-icon name="arrow" /></a></div>
        <div class="doctor-grid">
            @forelse($doctors as $profile)
            <article class="doctor-card">
                <a class="doctor-photo" href="{{ route('doctors.show', $profile->user) }}"><img src="{{ $profile->user->avatar_url }}" alt="{{ $profile->user->name }}"><span class="availability {{ $profile->is_available ? '' : 'offline' }}"><i></i>{{ $profile->is_available ? 'Available' : 'Next opening soon' }}</span></a>
                <div class="doctor-info"><div class="doctor-specialty">{{ $profile->specialty }}</div><h3><a href="{{ route('doctors.show', $profile->user) }}">{{ $profile->user->name }}</a></h3><p>{{ $profile->qualification }} · {{ $profile->experience_years }} years</p><div class="doctor-meta"><span><x-icon name="star" /> {{ $profile->rating }} <small>({{ $profile->review_count }})</small></span><strong>৳{{ number_format($profile->consultation_fee) }}</strong></div></div>
            </article>
            @empty
            <div class="empty-state">Doctor profiles will appear here after the demo data is seeded.</div>
            @endforelse
        </div>
    </div>
</section>

<section class="section steps-section" id="how-it-works">
    <div class="container steps-layout">
        <div class="section-heading sticky-heading"><span class="section-label">Three gentle steps</span><h2>From “I need help” to <em>“I feel heard.”</em></h2><p>No confusing queues. No payment guesswork. Just a guided path into your appointment.</p><a href="{{ route('register') }}" class="button button-dark">Create free account <x-icon name="arrow" /></a></div>
        <div class="steps-list">
            <article><span class="step-number">01</span><div class="step-icon"><x-icon name="search" /></div><div><h3>Choose the right doctor</h3><p>Search by specialty, review qualifications, availability, experience, and consultation fee.</p></div></article>
            <article><span class="step-number">02</span><div class="step-icon"><x-icon name="calendar" /></div><div><h3>Book and pay securely</h3><p>Share your symptoms, select a time, and complete checkout through SSLCOMMERZ.</p></div></article>
            <article><span class="step-number">03</span><div class="step-icon"><x-icon name="video" /></div><div><h3>Join from your dashboard</h3><p>Your private meeting opens 30 minutes before the visit. Both patient and doctor use the same protected link.</p></div></article>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container"><div class="cta-card"><div class="cta-pattern"></div><div><span class="section-label light">Care starts with one conversation</span><h2>Ready to meet your doctor?</h2><p>Browse verified profiles and reserve a consultation that fits your day.</p></div><div class="cta-actions"><a href="{{ route('doctors.index') }}" class="button button-light">Find a doctor <x-icon name="arrow" /></a><a href="{{ route('register', ['role' => 'doctor']) }}" class="cta-link">I’m a doctor</a></div></div></div>
</section>
@endsection
