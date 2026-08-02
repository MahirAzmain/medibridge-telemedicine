<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AppointmentPaymentService
{
    public function markPaid(Payment $payment, array $gatewayData): Payment
    {
        return DB::transaction(function () use ($payment, $gatewayData) {
            $payment = Payment::query()->with('appointment')->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === 'paid') {
                return $payment;
            }

            $status = strtoupper((string) ($gatewayData['status'] ?? ''));
            $transactionId = (string) ($gatewayData['tran_id'] ?? '');
            $currency = strtoupper((string) ($gatewayData['currency'] ?? 'BDT'));
            $amount = (float) ($gatewayData['amount'] ?? 0);
            $riskLevel = (int) ($gatewayData['risk_level'] ?? 0);

            if (! in_array($status, ['VALID', 'VALIDATED'], true)) {
                throw new RuntimeException('The gateway did not validate this payment.');
            }

            if ($transactionId !== $payment->transaction_id || abs($amount - (float) $payment->amount) > 0.01 || $currency !== $payment->currency) {
                throw new RuntimeException('The validated transaction details do not match the booking.');
            }

            if ($riskLevel === 1) {
                $payment->update([
                    'status' => 'risk_review',
                    'risk_level' => 1,
                    'gateway_response' => $gatewayData,
                    'validated_at' => now(),
                ]);
                $payment->appointment->update(['status' => 'payment_review']);

                return $payment;
            }

            $payment->update([
                'status' => 'paid',
                'gateway_validation_id' => $gatewayData['val_id'] ?? null,
                'risk_level' => 0,
                'card_type' => $gatewayData['card_type'] ?? null,
                'gateway_response' => $gatewayData,
                'validated_at' => now(),
            ]);

            $appointment = $payment->appointment;
            $appointment->update(['status' => 'confirmed', 'meeting_enabled_at' => now()]);

            LedgerEntry::firstOrCreate(['reference' => $payment->transaction_id.'-patient'], [
                'appointment_id' => $appointment->id,
                'user_id' => $appointment->patient_id,
                'type' => 'patient_payment',
                'amount' => -1 * (float) $appointment->total_amount,
                'currency' => 'BDT',
                'description' => 'Consultation payment',
            ]);

            LedgerEntry::firstOrCreate(['reference' => $payment->transaction_id.'-doctor'], [
                'appointment_id' => $appointment->id,
                'user_id' => $appointment->doctor_id,
                'type' => 'doctor_earning',
                'amount' => $appointment->consultation_fee,
                'currency' => 'BDT',
                'description' => 'Consultation earning',
            ]);

            LedgerEntry::firstOrCreate(['reference' => $payment->transaction_id.'-platform'], [
                'appointment_id' => $appointment->id,
                'user_id' => null,
                'type' => 'platform_fee',
                'amount' => $appointment->platform_fee,
                'currency' => 'BDT',
                'description' => 'MediBridge service fee',
            ]);

            return $payment->fresh();
        });
    }
}
