@extends('layouts.app')
@section('title', 'Dashboard — MediBridge')
@section('content')
<section class="dashboard-hero"><div class="container dash-heading"><div><span class="section-label light">{{ $user->isDoctor() ? 'Doctor workspace' : 'Patient dashboard' }}</span><h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ Str::before($user->name, ' ') }}.</h1><p>{{ $user->isDoctor() ? 'Your schedule and earnings, in one place.' : 'Your appointments and care journey, in one place.' }}</p></div>@if($user->isPatient())<a href="{{ route('doctors.index') }}" class="button button-light">Book a consultation <x-icon name="arrow" /></a>@endif</div></section>

<section class="dashboard-content"><div class="container">
    @if($user->isDoctor())
    <div class="metric-grid"><article><span class="metric-icon"><x-icon name="calendar" /></span><div><small>Upcoming</small><strong>{{ $appointments->whereIn('status', ['confirmed','awaiting_payment'])->where('scheduled_at', '>', now())->count() }}</strong><span>appointments</span></div></article><article><span class="metric-icon coral"><x-icon name="wallet" /></span><div><small>Available balance</small><strong>৳{{ number_format($walletBalance) }}</strong><span>doctor earnings</span></div></article><article><span class="metric-icon gold"><x-icon name="star" /></span><div><small>Your rating</small><strong>{{ $user->doctorProfile?->rating ?: '—' }}</strong><span>{{ $user->doctorProfile?->review_count ?: 0 }} patient reviews</span></div></article></div>
    @else
    <div class="metric-grid"><article><span class="metric-icon"><x-icon name="calendar" /></span><div><small>Upcoming</small><strong>{{ $appointments->where('scheduled_at', '>', now())->whereNotIn('status', ['cancelled','completed'])->count() }}</strong><span>appointments</span></div></article><article><span class="metric-icon coral"><x-icon name="video" /></span><div><small>Google Meet</small><strong>{{ $appointments->whereNotNull('meeting_url')->count() }}</strong><span>meeting links ready</span></div></article><article><span class="metric-icon gold"><x-icon name="heart" /></span><div><small>Care history</small><strong>{{ $appointments->where('status', 'completed')->count() }}</strong><span>completed visits</span></div></article></div>
    @endif

    <div class="dash-grid">
        <div class="dashboard-panel"><div class="panel-heading"><div><span class="section-label">Your schedule</span><h2>Appointments</h2></div>@if($user->isPatient())<a href="{{ route('doctors.index') }}">Find a doctor <x-icon name="arrow" /></a>@endif</div>
            <div class="appointment-list">
                @forelse($appointments as $appointment)
                @php($person = $user->isDoctor() ? $appointment->patient : $appointment->doctor)
                <a href="{{ route('appointments.show', $appointment) }}" class="appointment-row"><div class="date-tile"><strong>{{ $appointment->scheduled_at->format('d') }}</strong><span>{{ $appointment->scheduled_at->format('M') }}</span></div><div class="appointment-person"><div class="avatar">{{ collect(explode(' ', $person->name))->map(fn($n) => mb_substr($n, 0, 1))->take(2)->join('') }}</div><div><strong>{{ $person->name }}</strong><span>{{ $user->isDoctor() ? 'Patient' : $person->doctorProfile?->specialty }}</span></div></div><div class="appointment-time"><strong>{{ $appointment->scheduled_at->format('g:i A') }}</strong><span>{{ $appointment->duration_minutes }} min</span></div><span class="status-badge status-{{ $appointment->status }}">{{ str_replace('_', ' ', $appointment->status) }}</span><x-icon name="arrow" class="row-arrow" /></a>
                @empty<div class="empty-state"><x-icon name="calendar" /><h3>No appointments yet</h3><p>{{ $user->isDoctor() ? 'New patient bookings will appear here.' : 'Find a doctor and book your first consultation.' }}</p>@if($user->isPatient())<a class="button" href="{{ route('doctors.index') }}">Browse doctors</a>@endif</div>@endforelse
            </div>
        </div>

        <aside class="dash-sidebar">
            @if($user->isDoctor())
            <article class="wallet-card"><div class="wallet-top"><span><x-icon name="wallet" /></span><small>Available to withdraw</small></div><strong>৳{{ number_format($walletBalance) }}</strong><p>Paid consultation fees, minus submitted payouts.</p>
                <details><summary>Request payout <x-icon name="arrow" /></summary><form method="POST" action="{{ route('payouts.store') }}">@csrf<label>Amount (BDT)<input type="number" name="amount" min="500" max="{{ $walletBalance }}" placeholder="Minimum 500" required></label><label>Method<select name="method"><option value="bkash">bKash</option><option value="nagad">Nagad</option><option value="bank">Bank transfer</option></select></label><label>Account / number<input name="account_reference" placeholder="Payout destination" required></label><button class="button button-light button-block">Submit request</button></form></details>
            </article>
            <article class="dashboard-panel compact-panel"><div class="panel-heading"><div><span class="section-label">Recent</span><h3>Payouts</h3></div></div>@forelse($payouts as $payout)<div class="payout-row"><div><strong>৳{{ number_format($payout->amount) }}</strong><span>{{ ucfirst($payout->method) }}</span></div><span class="status-badge status-{{ $payout->status }}">{{ $payout->status }}</span></div>@empty<p class="muted-copy">No payout requests yet.</p>@endforelse</article>
            @else
            <article class="sidebar-cta"><span class="icon-tile"><x-icon name="stethoscope" /></span><h3>Need another consultation?</h3><p>Browse specialties and compare verified doctor profiles.</p><a class="button button-block" href="{{ route('doctors.index') }}">Find a doctor <x-icon name="arrow" /></a></article>
            <article class="safety-card"><x-icon name="shield" /><div><strong>Keep care secure</strong><p>Never share your meeting URL or account password. MediBridge will not ask for an OTP.</p></div></article>
            @endif
        </aside>
    </div>
</div></section>
@endsection
