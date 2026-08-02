<?php

namespace App\Http\Controllers;

use App\Models\DoctorProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Those credentials do not match our records.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users'],
            'phone' => ['required', 'string', 'max:24'],
            'role' => ['required', Rule::in(['patient', 'doctor'])],
            'password' => ['required', 'confirmed', 'min:8'],
            'specialty' => ['required_if:role,doctor', 'nullable', 'string', 'max:80'],
            'qualification' => ['required_if:role,doctor', 'nullable', 'string', 'max:120'],
            'license_number' => ['required_if:role,doctor', 'nullable', 'string', 'max:80', 'unique:doctor_profiles'],
            'consultation_fee' => ['required_if:role,doctor', 'nullable', 'numeric', 'min:100', 'max:20000'],
        ]);

        $user = User::create($data);

        if ($user->isDoctor()) {
            DoctorProfile::create([
                'user_id' => $user->id,
                'specialty' => $data['specialty'],
                'qualification' => $data['qualification'],
                'license_number' => $data['license_number'],
                'consultation_fee' => $data['consultation_fee'],
                'languages' => ['Bangla', 'English'],
                'is_verified' => false,
            ]);
        }

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', $user->isDoctor()
            ? 'Your doctor profile was created and is waiting for verification.'
            : 'Welcome to MediBridge.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
