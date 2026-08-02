@extends('layouts.app')
@section('title', 'Admin operations — MediBridge')
@section('content')
<section class="dashboard-hero admin-hero">
    <div class="container dash-heading">
        <div><span class="section-label light">Operations console</span><h1>Trust, payments, and care oversight.</h1><p>Review clinicians, connect services, and reconcile doctor payouts.</p></div>
        <span class="admin-lock"><x-icon name="shield" /> Admin only</span>
    </div>
</section>
<section class="dashboard-content"><div class="container">
    <div class="metric-grid">
        <article><span class="metric-icon"><x-icon name="user" /></span><div><small>Total accounts</small><strong>{{ number_format($stats['users']) }}</strong><span>patients, doctors, admins</span></div></article>
        <article><span class="metric-icon coral"><x-icon name="calendar" /></span><div><small>Appointments</small><strong>{{ number_format($stats['appointments']) }}</strong><span>all booking states</span></div></article>
        <article><span class="metric-icon gold"><x-icon name="wallet" /></span><div><small>Verified volume</small><strong>৳{{ number_format($stats['payments']) }}</strong><span>paid through gateway</span></div></article>
    </div>

    <div class="integration-grid">
        <article class="integration-card">
            <div class="integration-logo google-logo">G</div>
            <div class="integration-copy"><span>Video consultations</span><h3>Google Calendar & Meet</h3>
                @if($googleIntegration)<p>Connected{{ $googleIntegration->account_email ? ' as '.$googleIntegration->account_email : '' }}. Paid bookings can create Calendar events, Meet links, and attendee invitations.</p>
                @elseif($googleConfigured)<p>OAuth credentials are ready. Connect the calendar account that will organize consultation events.</p>
                @else<p>Add the Google OAuth client ID, secret, and callback URI to enable Meet-link creation.</p>@endif
            </div>
            <div class="integration-action">
                @if($googleIntegration)
                    <span class="connection-status connected"><i></i> Connected</span>
                    <form method="POST" action="{{ route('integrations.google.disconnect') }}" onsubmit="return confirm('Disconnect Google Calendar? Existing Meet links will remain.')">@csrf @method('DELETE')<button class="text-button">Disconnect</button></form>
                @else
                    <span class="connection-status {{ $googleConfigured ? 'ready' : '' }}"><i></i>{{ $googleConfigured ? 'Ready to connect' : 'Needs credentials' }}</span>
                    <a class="button button-sm" href="{{ route('integrations.google.connect') }}">Connect Google</a>
                @endif
            </div>
        </article>
        <article class="integration-card">
            <div class="integration-logo ssl-logo">SSL</div>
            <div class="integration-copy"><span>Patient checkout</span><h3>SSLCOMMERZ</h3><p>{{ $sslcommerzStatus['mode'] === 'sandbox' ? 'Official sandbox endpoints are active for hosted checkout and Order Validation API calls.' : ($sslcommerzStatus['mode'] === 'live' ? 'Live merchant endpoints are active.' : 'The local simulator is active; no money moves.') }}</p></div>
            <div class="integration-action"><span class="connection-status {{ $sslcommerzStatus['configured'] || $sslcommerzStatus['mode'] === 'demo' ? 'connected' : '' }}"><i></i>{{ ucfirst($sslcommerzStatus['mode']) }} mode</span><small>{{ $sslcommerzStatus['configured'] ? 'Merchant credentials loaded' : ($sslcommerzStatus['mode'] === 'demo' ? 'Safe local preview' : 'Credentials required') }}</small></div>
        </article>
    </div>

    @if($pendingMeetings->isNotEmpty())
    <section class="dashboard-panel meeting-queue-panel"><div class="panel-heading"><div><span class="section-label">Google Meet queue</span><h2>Paid appointments awaiting links</h2></div><span class="queue-count">{{ $pendingMeetings->count() }} waiting</span></div>
        <div class="admin-list">@foreach($pendingMeetings as $appointment)<article class="admin-row"><span class="icon-tile"><x-icon name="video" /></span><div><strong>{{ $appointment->doctor->name }} & {{ $appointment->patient->name }}</strong><span>{{ $appointment->scheduled_at->format('D, j M · g:i A') }}</span><small>Appointment {{ Str::substr($appointment->public_id, -8) }}</small></div><form method="POST" action="{{ route('admin.appointments.google-meet', $appointment) }}">@csrf<button class="button button-sm">Create Meet link</button></form></article>@endforeach</div>
    </section>
    @endif

    <div class="admin-grid">
        <section class="dashboard-panel"><div class="panel-heading"><div><span class="section-label">Clinical network</span><h2>Doctor verification</h2></div><span class="queue-count">{{ $pendingDoctors->count() }} waiting</span></div>
            <div class="admin-list">@forelse($pendingDoctors as $profile)<article class="admin-row"><div class="avatar">{{ collect(explode(' ', $profile->user->name))->map(fn($n) => mb_substr($n, 0, 1))->take(2)->join('') }}</div><div><strong>{{ $profile->user->name }}</strong><span>{{ $profile->specialty }} · {{ $profile->qualification }}</span><small>License: {{ $profile->license_number }} · Fee: ৳{{ number_format($profile->consultation_fee) }}</small></div><form method="POST" action="{{ route('admin.doctors.verify', $profile) }}">@csrf @method('PATCH')<button class="button button-sm"><x-icon name="check" /> Verify</button></form></article>@empty<div class="empty-state"><x-icon name="shield" /><h3>Verification queue is clear</h3><p>New doctor registrations will appear here.</p></div>@endforelse</div>
        </section>
        <section class="dashboard-panel"><div class="panel-heading"><div><span class="section-label">Disbursements</span><h2>Payout review</h2></div><span class="queue-count">{{ $pendingPayouts->count() }} waiting</span></div>
            <div class="admin-list">@forelse($pendingPayouts as $payout)<article class="admin-row payout-admin-row"><span class="icon-tile coral"><x-icon name="wallet" /></span><div><strong>{{ $payout->doctor->name }} · ৳{{ number_format($payout->amount) }}</strong><span>{{ strtoupper($payout->method) }} · {{ $payout->account_reference }}</span><small>Requested {{ $payout->created_at->diffForHumans() }}</small></div><form method="POST" action="{{ route('admin.payouts.paid', $payout) }}">@csrf @method('PATCH')<button class="button button-sm">Mark paid</button></form></article>@empty<div class="empty-state"><x-icon name="wallet" /><h3>No payout requests</h3><p>Doctor withdrawals will appear here for manual review.</p></div>@endforelse</div>
        </section>
    </div>
    <article class="admin-caution"><x-icon name="info" /><div><strong>Operational note</strong><p>“Mark paid” records that your team completed a bKash, Nagad, or bank transfer outside SSLCOMMERZ. It does not initiate a disbursement. Confirm the destination and transfer receipt first.</p></div></article>
</div></section>
@endsection
