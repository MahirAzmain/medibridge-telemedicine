@extends('layouts.app')
@section('title', 'Appointment — MediBridge')
@section('content')
@php
    $isPatient = auth()->id() === $appointment->patient_id;
    $counterpart = $isPatient ? $appointment->doctor : $appointment->patient;
    $paid = $appointment->isPaid();
@endphp
<section class="dashboard-hero"><div class="container"><a class="back-link light-back" href="{{ route('dashboard') }}">← Back to dashboard</a><div class="dash-heading"><div><span class="section-label light">Appointment {{ Str::substr($appointment->public_id, -6) }}</span><h1>{{ $paid ? 'Your consultation is confirmed.' : 'One step left to confirm.' }}</h1><p>{{ $appointment->scheduled_at->format('l, F j · g:i A') }} (Asia/Dhaka)</p></div><span class="status-badge status-{{ $appointment->status }}">{{ str_replace('_', ' ', $appointment->status) }}</span></div></div></section>

<section class="section appointment-page"><div class="container appointment-layout">
    <div class="appointment-main">
        <article class="detail-card person-summary"><div class="avatar avatar-lg">{{ collect(explode(' ', $counterpart->name))->map(fn($n) => mb_substr($n, 0, 1))->take(2)->join('') }}</div><div><small>{{ $isPatient ? 'Your doctor' : 'Your patient' }}</small><h2>{{ $counterpart->name }}</h2><p>{{ $isPatient ? $appointment->doctor->doctorProfile->specialty.' · '.$appointment->doctor->doctorProfile->qualification : $counterpart->email }}</p></div>@if($isPatient)<a href="{{ route('doctors.show', $counterpart) }}" class="text-link">View profile</a>@endif</article>
        <article class="detail-card"><div class="card-title-row"><h2>Appointment details</h2><span class="icon-tile"><x-icon name="calendar" /></span></div><div class="detail-grid"><div><span>Date & time</span><strong>{{ $appointment->scheduled_at->format('D, j M Y') }}<br>{{ $appointment->scheduled_at->format('g:i A') }}</strong></div><div><span>Duration</span><strong>{{ $appointment->duration_minutes }} minutes</strong></div><div><span>Format</span><strong>Secure video call</strong></div><div><span>Timezone</span><strong>Asia/Dhaka</strong></div></div><div class="symptom-box"><span>Consultation note</span><p>{{ $appointment->symptoms }}</p></div></article>
        @if($paid && $appointment->meeting_url)
        <article class="meeting-ready-card"><div class="meeting-ready-icon"><x-icon name="video" /></div><div><span class="section-label light">Google Meet ready</span><h2>Join when it’s time</h2><p>A Calendar invitation was sent to both participants. The protected join route opens 30 minutes before the appointment.</p></div><a href="{{ route('meetings.show', $appointment) }}" class="button button-light">Open Google Meet <x-icon name="arrow" /></a></article>
        @elseif($paid)
        <article class="meeting-pending-card"><div class="meeting-ready-icon"><x-icon name="clock" /></div><div><span class="section-label">Google Meet pending</span><h2>Your payment is confirmed.</h2><p>The Calendar event and Meet link are being prepared. Refresh this page shortly or contact support if it remains pending.</p></div></article>
        @endif
    </div>
    <aside>
        <article class="payment-summary-card"><h2>{{ $paid ? 'Payment receipt' : 'Payment summary' }}</h2><div class="payment-lines"><span><span>Doctor consultation</span><strong>৳{{ number_format($appointment->consultation_fee) }}</strong></span><span><span>MediBridge service</span><strong>৳{{ number_format($appointment->platform_fee) }}</strong></span></div><div class="payment-total"><span>Total</span><strong>৳{{ number_format($appointment->total_amount) }}</strong></div>
            @if($paid)<div class="paid-stamp"><x-icon name="check" /><div><strong>Paid & verified</strong><small>{{ $appointment->payment->card_type ?: 'SSLCOMMERZ' }} · {{ $appointment->payment->validated_at?->format('j M Y') }}</small></div></div>
            @elseif($isPatient)<form method="POST" action="{{ route('payments.start', $appointment) }}">@csrf<button class="button button-lg button-block">Pay with SSLCOMMERZ <x-icon name="arrow" /></button></form><p class="payment-note"><x-icon name="shield" /> Cards, mobile banking, and supported local payment methods are handled on SSLCOMMERZ checkout.</p>
            @else<div class="waiting-payment"><x-icon name="clock" /><p>Waiting for the patient to complete payment.</p></div>@endif
        </article>
        @if(!$isPatient && $paid && $appointment->status !== 'completed')<form method="POST" action="{{ route('appointments.complete', $appointment) }}" class="complete-form">@csrf @method('PATCH')<button class="button button-ghost button-block"><x-icon name="check" /> Mark consultation complete</button></form>@endif
        <article class="support-card"><x-icon name="shield" /><div><strong>Something doesn’t look right?</strong><p>Keep the appointment ID above when contacting support.</p></div></article>
    </aside>
</div></section>
@endsection
