<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MeetingController extends Controller
{
    public function show(Request $request, Appointment $appointment): RedirectResponse
    {
        $appointment->load(['patient', 'doctor', 'payment']);
        abort_unless($appointment->isParticipant($request->user()), 403);
        abort_unless($appointment->isPaid() && in_array($appointment->status, ['confirmed', 'completed'], true), 403, 'Payment is required before joining.');
        abort_unless($appointment->meeting_url, 503, 'The Google Meet link is still being prepared.');

        $opensAt = $appointment->scheduled_at->copy()->subMinutes(30);
        $closesAt = $appointment->scheduled_at->copy()->addMinutes($appointment->duration_minutes + 120);
        abort_unless(now()->between($opensAt, $closesAt), 403, 'The Google Meet link opens 30 minutes before the appointment.');

        return redirect()->away($appointment->meeting_url);
    }
}
