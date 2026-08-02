<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\GoogleIntegration;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;
use App\Services\GoogleMeetService;
use App\Services\SslCommerzGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request, GoogleMeetService $google, SslCommerzGateway $sslcommerz): View
    {
        $this->authorizeAdmin($request);

        return view('admin.dashboard', [
            'pendingDoctors' => DoctorProfile::with('user')->where('is_verified', false)->latest()->get(),
            'pendingPayouts' => Payout::with('doctor')->where('status', 'pending')->latest()->get(),
            'pendingMeetings' => Appointment::with(['patient', 'doctor'])
                ->whereNull('meeting_url')
                ->whereHas('payment', fn ($query) => $query->where('status', 'paid'))
                ->latest('scheduled_at')
                ->limit(10)
                ->get(),
            'googleIntegration' => GoogleIntegration::where('provider', 'google')->first(),
            'googleConfigured' => $google->isConfigured(),
            'sslcommerzStatus' => [
                'mode' => $sslcommerz->mode(),
                'configured' => $sslcommerz->isConfigured(),
            ],
            'stats' => [
                'users' => User::count(),
                'appointments' => Appointment::count(),
                'payments' => Payment::where('status', 'paid')->sum('amount'),
            ],
        ]);
    }

    public function verifyDoctor(Request $request, DoctorProfile $profile): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $profile->update(['is_verified' => true, 'is_available' => true]);

        return back()->with('success', $profile->user->name.' is now visible in the doctor directory.');
    }

    public function markPayoutPaid(Request $request, Payout $payout): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_unless($payout->status === 'pending', 422);
        $payout->update(['status' => 'paid', 'processed_at' => now()]);

        return back()->with('success', 'Payout marked paid after external transfer confirmation.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }
}
