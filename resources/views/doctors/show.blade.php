@extends('layouts.app')
@section('title', $doctor->name.' — MediBridge')
@section('content')
@php($profile = $doctor->doctorProfile)
<section class="profile-hero"><div class="container"><a class="back-link" href="{{ route('doctors.index') }}">← Back to all doctors</a><div class="profile-grid">
    <div class="profile-main"><div class="profile-photo"><img src="{{ $doctor->avatar_url }}" alt="{{ $doctor->name }}"><span class="availability"><i></i>{{ $profile->is_available ? 'Accepting appointments' : 'Limited availability' }}</span></div><div class="profile-title"><span class="doctor-specialty">{{ $profile->specialty }}</span><h1>{{ $doctor->name }}</h1><p>{{ $profile->qualification }}</p><div class="profile-chips"><span><x-icon name="star" /> {{ $profile->rating }} ({{ $profile->review_count }} reviews)</span><span><x-icon name="stethoscope" /> {{ $profile->experience_years }} years</span><span><x-icon name="video" /> Video consultation</span></div></div></div>
    <div class="fee-card"><small>Consultation fee</small><strong>৳{{ number_format($profile->consultation_fee) }}</strong><span>+ service fee shown before checkout</span><a href="#book" class="button button-block">Choose a time <x-icon name="arrow" /></a></div>
</div></div></section>

<section class="section profile-content"><div class="container profile-content-grid">
    <div class="profile-details"><article><h2>About {{ Str::before($doctor->name, ' ') }}</h2><p>{{ $profile->bio }}</p></article><article><h2>Credentials & communication</h2><div class="credential-grid"><div><span>Qualification</span><strong>{{ $profile->qualification }}</strong></div><div><span>License</span><strong>{{ $profile->license_number }}</strong></div><div><span>Languages</span><strong>{{ implode(', ', $profile->languages ?? []) }}</strong></div><div><span>Experience</span><strong>{{ $profile->experience_years }} years</strong></div></div></article><article class="care-note"><x-icon name="shield" /><div><h3>Before you book</h3><p>Online consultation is suitable for non-emergency advice, follow-ups, and care planning. For an emergency, contact local emergency services.</p></div></article></div>
    <aside class="booking-card" id="book"><div class="booking-heading"><div><span class="section-label">Reserve your visit</span><h2>Book consultation</h2></div><x-icon name="calendar" /></div>
        @auth
            @if(auth()->user()->isPatient())
            <form method="POST" action="{{ route('appointments.store', $doctor) }}">@csrf
                <label>Appointment date & time<input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', now()->addDay()->setTime(18, 0)->format('Y-m-d\TH:i')) }}" min="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}" max="{{ now()->addDays(30)->format('Y-m-d\TH:i') }}" required></label>@error('scheduled_at')<p class="field-error">{{ $message }}</p>@enderror
                <label>What would you like help with?<textarea name="symptoms" rows="5" placeholder="Share symptoms, how long you have had them, and any relevant context..." required>{{ old('symptoms') }}</textarea></label>@error('symptoms')<p class="field-error">{{ $message }}</p>@enderror
                <div class="price-breakdown"><span><span>Doctor fee</span><strong>৳{{ number_format($profile->consultation_fee) }}</strong></span><span><span>Service fee</span><strong>Calculated next</strong></span></div>
                <button class="button button-lg button-block">Reserve appointment <x-icon name="arrow" /></button><p class="form-note centered-note"><x-icon name="lock" /> You pay after reviewing the final total.</p>
            </form>
            @else<div class="role-message"><x-icon name="user" /><h3>Patient account required</h3><p>Doctor accounts cannot create patient bookings.</p><a href="{{ route('dashboard') }}" class="button button-block">Go to dashboard</a></div>@endif
        @else
            <div class="role-message"><x-icon name="lock" /><h3>Sign in to reserve</h3><p>Create a patient account or sign in before choosing your consultation time.</p><a href="{{ route('login') }}" class="button button-block">Sign in to continue</a><a href="{{ route('register') }}" class="text-link centered-link">Create free account</a></div>
        @endauth
    </aside>
</div></section>
@endsection
