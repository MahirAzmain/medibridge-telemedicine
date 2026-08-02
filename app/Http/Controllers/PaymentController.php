<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use App\Services\AppointmentPaymentService;
use App\Services\GoogleMeetService;
use App\Services\SslCommerzGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    public function start(Request $request, Appointment $appointment, SslCommerzGateway $gateway): RedirectResponse
    {
        abort_unless($request->user()->id === $appointment->patient_id, 403);
        $appointment->load('payment', 'patient');

        if ($appointment->isPaid()) {
            return redirect()->route('appointments.show', $appointment)->with('success', 'This appointment is already paid.');
        }

        $payment = $appointment->payment ?: Payment::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'transaction_id' => 'MB'.now()->format('ymd').Str::upper(Str::random(18)),
            'amount' => $appointment->total_amount,
            'currency' => 'BDT',
            'status' => 'initiated',
        ]);

        try {
            $session = $gateway->createSession($payment, $appointment, $appointment->patient);
            $payment->update([
                'gateway_session_id' => $session['sessionkey'] ?? null,
                'gateway_response' => $session,
            ]);

            return redirect()->away($session['GatewayPageURL']);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Payment could not be started. Check the gateway credentials and try again.');
        }
    }

    public function demo(Request $request, Appointment $appointment, SslCommerzGateway $gateway): View
    {
        abort_unless($gateway->isDemo() && $request->user()->id === $appointment->patient_id, 404);
        $appointment->load(['doctor.doctorProfile', 'payment']);

        return view('payments.demo', compact('appointment'));
    }

    public function demoComplete(Request $request, Appointment $appointment, SslCommerzGateway $gateway, AppointmentPaymentService $payments, GoogleMeetService $googleMeet): RedirectResponse
    {
        abort_unless($gateway->isDemo() && $request->user()->id === $appointment->patient_id, 404);
        $payment = $appointment->payment;
        abort_unless($payment, 404);

        $verifiedPayment = $payments->markPaid($payment, [
            'status' => 'VALIDATED',
            'tran_id' => $payment->transaction_id,
            'val_id' => 'DEMO-'.Str::upper(Str::random(12)),
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
            'risk_level' => 0,
            'card_type' => 'DEMO CARD',
        ]);
        $meetingCreated = $this->createMeeting($verifiedPayment->appointment, $googleMeet);

        return redirect()->route('appointments.show', $appointment)->with('success', $meetingCreated
            ? 'Demo payment confirmed. Google Meet invitations were created.'
            : 'Demo payment confirmed. Connect Google Calendar from the admin console to create the Meet link.');
    }

    public function success(Request $request, SslCommerzGateway $gateway, AppointmentPaymentService $payments, GoogleMeetService $googleMeet): RedirectResponse
    {
        $payment = Payment::where('transaction_id', $request->string('tran_id'))->firstOrFail();

        try {
            $validated = $gateway->validate((string) $request->input('val_id'));
            $verifiedPayment = $payments->markPaid($payment, $validated);

            if ($verifiedPayment->status === 'risk_review') {
                return redirect()->route('home')->with('error', 'The payment was received but flagged for manual review. The meeting remains locked until approval.');
            }

            $this->createMeeting($verifiedPayment->appointment, $googleMeet);

            return redirect()->route('appointments.show', $payment->appointment)->with('success', 'Payment verified and appointment confirmed.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('home')->with('error', 'Payment returned, but verification failed. Our records have not been credited.');
        }
    }

    public function fail(Request $request): RedirectResponse
    {
        $this->markFailed($request, 'failed');

        return redirect()->route('home')->with('error', 'The payment was declined. You can try again from your booking.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->markFailed($request, 'cancelled');

        return redirect()->route('home')->with('error', 'Payment was cancelled.');
    }

    public function ipn(Request $request, SslCommerzGateway $gateway, AppointmentPaymentService $payments, GoogleMeetService $googleMeet): JsonResponse
    {
        $payment = Payment::where('transaction_id', $request->string('tran_id'))->first();
        if (! $payment || ! $request->filled('val_id')) {
            return response()->json(['received' => false], 404);
        }

        try {
            $verifiedPayment = $payments->markPaid($payment, $gateway->validate((string) $request->input('val_id')));
            if ($verifiedPayment->status === 'paid') {
                $this->createMeeting($verifiedPayment->appointment, $googleMeet);
            }

            return response()->json(['received' => true]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['received' => false], 422);
        }
    }

    private function markFailed(Request $request, string $status): void
    {
        Payment::where('transaction_id', $request->string('tran_id'))->where('status', '!=', 'paid')->update(['status' => $status]);
    }

    private function createMeeting(Appointment $appointment, GoogleMeetService $googleMeet): bool
    {
        try {
            return filled($googleMeet->ensureMeeting($appointment));
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
