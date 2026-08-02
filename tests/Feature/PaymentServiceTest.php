<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\User;
use App\Services\AppointmentPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_validated_payment_confirms_once_and_posts_the_fee_split_once(): void
    {
        [$payment, $appointment, $doctor] = $this->paymentFixture();
        $service = app(AppointmentPaymentService::class);
        $payload = [
            'status' => 'VALIDATED',
            'tran_id' => $payment->transaction_id,
            'val_id' => 'VALID-001',
            'amount' => '1050.00',
            'currency' => 'BDT',
            'risk_level' => 0,
            'card_type' => 'VISA',
        ];

        $service->markPaid($payment, $payload);
        $service->markPaid($payment->fresh(), $payload);

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->assertCount(3, LedgerEntry::all());
        $this->assertEquals(1000, LedgerEntry::where('user_id', $doctor->id)->where('type', 'doctor_earning')->value('amount'));
    }

    public function test_mismatched_gateway_amount_is_rejected_without_crediting_anyone(): void
    {
        [$payment] = $this->paymentFixture();

        $this->expectException(RuntimeException::class);
        try {
            app(AppointmentPaymentService::class)->markPaid($payment, [
                'status' => 'VALIDATED',
                'tran_id' => $payment->transaction_id,
                'amount' => '10.00',
                'currency' => 'BDT',
            ]);
        } finally {
            $this->assertDatabaseCount('ledger_entries', 0);
            $this->assertSame('initiated', $payment->fresh()->status);
        }
    }

    private function paymentFixture(): array
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $doctor = User::factory()->create(['role' => 'doctor']);
        $appointment = Appointment::create([
            'public_id' => (string) Str::ulid(),
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addHour(),
            'status' => 'awaiting_payment',
            'symptoms' => 'Payment service test appointment with sufficient details.',
            'consultation_fee' => 1000,
            'platform_fee' => 50,
            'total_amount' => 1050,
            'meeting_room' => 'medibridge-'.Str::lower(Str::random(20)),
        ]);
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'transaction_id' => 'MB'.Str::upper(Str::random(20)),
            'amount' => 1050,
            'currency' => 'BDT',
            'status' => 'initiated',
        ]);

        return [$payment, $appointment, $doctor];
    }
}
