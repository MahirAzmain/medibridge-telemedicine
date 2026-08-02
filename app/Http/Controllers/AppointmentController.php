<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function store(Request $request, User $doctor): RedirectResponse
    {
        abort_unless($request->user()->isPatient(), 403, 'Only patient accounts can book consultations.');
        abort_unless($doctor->isDoctor() && $doctor->doctorProfile?->is_verified && $doctor->doctorProfile?->is_available, 404);

        $data = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now', 'before:+30 days'],
            'symptoms' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $conflict = Appointment::query()
            ->where('doctor_id', $doctor->id)
            ->where('scheduled_at', $data['scheduled_at'])
            ->whereNotIn('status', ['cancelled', 'failed'])
            ->exists();

        if ($conflict) {
            return back()->withErrors(['scheduled_at' => 'That time was just booked. Please choose another slot.'])->withInput();
        }

        $publicId = (string) Str::ulid();
        $fee = (float) $doctor->doctorProfile->consultation_fee;
        $platformFee = round(max(49, $fee * 0.05), 2);

        $appointment = Appointment::create([
            'public_id' => $publicId,
            'patient_id' => $request->user()->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => $data['scheduled_at'],
            'status' => 'awaiting_payment',
            'symptoms' => $data['symptoms'],
            'consultation_fee' => $fee,
            'platform_fee' => $platformFee,
            'total_amount' => $fee + $platformFee,
            'meeting_room' => 'medibridge-'.strtolower($publicId).'-'.Str::lower(Str::random(10)),
        ]);

        return redirect()->route('appointments.show', $appointment)->with('success', 'Your slot is reserved. Complete payment to confirm it.');
    }

    public function show(Request $request, Appointment $appointment): View
    {
        abort_unless($appointment->isParticipant($request->user()), 403);
        $appointment->load(['patient', 'doctor.doctorProfile', 'payment']);

        return view('appointments.show', compact('appointment'));
    }

    public function complete(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->id === $appointment->doctor_id && $appointment->isPaid(), 403);
        $appointment->update(['status' => 'completed', 'completed_at' => now()]);

        return back()->with('success', 'Consultation marked complete.');
    }
}
