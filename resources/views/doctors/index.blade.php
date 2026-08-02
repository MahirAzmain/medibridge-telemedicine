@extends('layouts.app')
@section('title', 'Find a doctor — MediBridge')
@section('content')
<section class="page-hero doctors-hero"><div class="container"><div><span class="section-label">Find your care team</span><h1>A good appointment starts with the <em>right match.</em></h1><p>Browse verified doctors, compare fees and experience, then choose a time that works for you.</p></div><div class="hero-stat-card"><span class="icon-tile"><x-icon name="stethoscope" /></span><strong>{{ $doctors->total() }}</strong><small>verified doctors ready to help</small></div></div></section>

<section class="section listing-section"><div class="container">
    <form class="doctor-filters" action="{{ route('doctors.index') }}" method="GET"><label class="search-field"><x-icon name="search" /><input name="q" value="{{ request('q') }}" placeholder="Search by doctor name"></label><label class="select-field"><select name="specialty"><option value="">All specialties</option>@foreach($specialties as $specialty)<option value="{{ $specialty }}" @selected(request('specialty') === $specialty)>{{ $specialty }}</option>@endforeach</select></label><button class="button">Search <x-icon name="arrow" /></button>@if(request()->hasAny(['q','specialty']))<a class="clear-filter" href="{{ route('doctors.index') }}">Clear</a>@endif</form>
    <div class="listing-heading"><div><h2>Available clinicians</h2><p>{{ $doctors->total() }} doctors match your search</p></div><span class="verified-key"><x-icon name="shield" /> Verified profiles</span></div>
    <div class="doctor-grid doctor-grid-listing">
        @forelse($doctors as $doctor)
        @php($profile = $doctor->doctorProfile)
        <article class="doctor-card">
            <a class="doctor-photo" href="{{ route('doctors.show', $doctor) }}"><img src="{{ $doctor->avatar_url }}" alt="{{ $doctor->name }}"><span class="availability {{ $profile->is_available ? '' : 'offline' }}"><i></i>{{ $profile->is_available ? 'Available now' : 'Limited availability' }}</span></a>
            <div class="doctor-info"><div class="doctor-specialty">{{ $profile->specialty }}</div><h3><a href="{{ route('doctors.show', $doctor) }}">{{ $doctor->name }}</a></h3><p>{{ $profile->qualification }} · {{ $profile->experience_years }} years</p><div class="doctor-meta"><span><x-icon name="star" /> {{ $profile->rating }} <small>({{ $profile->review_count }})</small></span><strong>৳{{ number_format($profile->consultation_fee) }}</strong></div><a class="card-action" href="{{ route('doctors.show', $doctor) }}">View profile & book <x-icon name="arrow" /></a></div>
        </article>
        @empty
        <div class="empty-state full-span"><x-icon name="search" /><h3>No doctors found</h3><p>Try a different name or specialty.</p></div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $doctors->links() }}</div>
</div></section>
@endsection
