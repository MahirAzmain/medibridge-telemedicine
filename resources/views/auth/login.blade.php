@extends('layouts.app')
@section('title', 'Sign in — MediBridge')
@section('body-class', 'auth-page')
@section('minimal-footer', 'true')
@section('content')
<section class="auth-shell">
    <div class="auth-story"><div class="auth-story-content"><span class="section-label light">Welcome back</span><h1>Your care journey continues here.</h1><p>Appointments, payments, earnings, and secure meeting links—organized into one clear dashboard.</p><div class="auth-quote"><div class="quote-mark">“</div><p>Healthcare feels different when every detail is easy to understand.</p><span>MediBridge care principle</span></div></div></div>
    <div class="auth-form-wrap"><div class="auth-form"><div class="eyebrow"><span class="eyebrow-dot"></span> Secure account access</div><h2>Sign in to MediBridge</h2><p class="form-intro">New here? <a href="{{ route('register') }}">Create a free account</a></p>
        <form method="POST" action="{{ route('login.store') }}">@csrf
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required autofocus></label>@error('email')<p class="field-error">{{ $message }}</p>@enderror
            <label>Password<input type="password" name="password" placeholder="Your password" autocomplete="current-password" required></label>@error('password')<p class="field-error">{{ $message }}</p>@enderror
            <label class="check-label"><input type="checkbox" name="remember" value="1"><span>Keep me signed in</span></label>
            <button class="button button-lg button-block">Sign in <x-icon name="arrow" /></button>
        </form>
        <div class="demo-credentials"><strong>Demo accounts</strong><span>Patient: patient@medibridge.test</span><span>Doctor: doctor@medibridge.test</span><span>Admin: admin@medibridge.test</span><small>Password: password</small></div>
    </div></div>
</section>
@endsection
