@extends('layouts.app')
@section('title', 'Create account — MediBridge')
@section('body-class', 'auth-page')
@section('minimal-footer', 'true')
@section('content')
<section class="auth-shell register-shell">
    <div class="auth-story"><div class="auth-story-content"><span class="section-label light">A calmer way to care</span><h1>One account. One connected health journey.</h1><p>Patients book and meet. Doctors manage consultations and earnings. Pick the path that belongs to you.</p><div class="auth-benefits"><span><x-icon name="check" /> Transparent BDT fees</span><span><x-icon name="check" /> Protected meeting access</span><span><x-icon name="check" /> Clear appointment history</span></div></div></div>
    <div class="auth-form-wrap"><div class="auth-form auth-form-wide"><div class="eyebrow"><span class="eyebrow-dot"></span> Join MediBridge</div><h2>Create your account</h2><p class="form-intro">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
        <form method="POST" action="{{ route('register.store') }}" data-register-form>@csrf
            <div class="role-picker">
                <label><input type="radio" name="role" value="patient" {{ old('role', request('role', 'patient')) === 'patient' ? 'checked' : '' }}><span><x-icon name="heart" /><strong>I’m a patient</strong><small>I want to book care</small></span></label>
                <label><input type="radio" name="role" value="doctor" {{ old('role', request('role')) === 'doctor' ? 'checked' : '' }}><span><x-icon name="stethoscope" /><strong>I’m a doctor</strong><small>I want to provide care</small></span></label>
            </div>
            <div class="form-grid"><label>Full name<input name="name" value="{{ old('name') }}" placeholder="Your full name" required></label><label>Phone number<input name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required></label></div>
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required></label>
            <div class="doctor-fields" data-doctor-fields>
                <div class="form-grid"><label>Specialty<input name="specialty" value="{{ old('specialty') }}" placeholder="e.g. Cardiology"></label><label>Qualification<input name="qualification" value="{{ old('qualification') }}" placeholder="e.g. MBBS, FCPS"></label></div>
                <div class="form-grid"><label>BMDC / license number<input name="license_number" value="{{ old('license_number') }}" placeholder="Registration number"></label><label>Consultation fee (BDT)<input type="number" name="consultation_fee" value="{{ old('consultation_fee', 800) }}" min="100"></label></div>
                <p class="form-note"><x-icon name="shield" /> Doctor profiles remain hidden until an administrator verifies the submitted credentials.</p>
            </div>
            <div class="form-grid"><label>Password<input type="password" name="password" placeholder="At least 8 characters" required></label><label>Confirm password<input type="password" name="password_confirmation" placeholder="Repeat password" required></label></div>
            @if($errors->any())<div class="error-summary">{{ $errors->first() }}</div>@endif
            <button class="button button-lg button-block">Create account <x-icon name="arrow" /></button>
            <p class="terms-note">By creating an account, you agree to use MediBridge responsibly and understand it is not an emergency service.</p>
        </form>
    </div></div>
</section>
@endsection
