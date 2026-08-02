<?php

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use App\Models\Payout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        $appointments = ($user->isDoctor() ? $user->doctorAppointments() : $user->patientAppointments())
            ->with(['doctor.doctorProfile', 'patient', 'payment'])
            ->latest('scheduled_at')
            ->limit(12)
            ->get();

        $walletBalance = 0;
        $payouts = collect();

        if ($user->isDoctor()) {
            $earned = (float) LedgerEntry::where('user_id', $user->id)->where('type', 'doctor_earning')->sum('amount');
            $reserved = (float) Payout::where('doctor_id', $user->id)->whereIn('status', ['pending', 'paid'])->sum('amount');
            $walletBalance = max(0, $earned - $reserved);
            $payouts = Payout::where('doctor_id', $user->id)->latest()->limit(5)->get();
        }

        return view('dashboard', compact('user', 'appointments', 'walletBalance', 'payouts'));
    }
}
