<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use App\Services\SslCommerzGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SslCommerzGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_sandbox_mode_uses_the_official_session_and_validation_endpoints(): void
    {
        config([
            'services.sslcommerz.mode' => 'sandbox',
            'services.sslcommerz.store_id' => 'sandbox-store',
            'services.sslcommerz.store_password' => 'sandbox-password',
        ]);

        $patient = User::factory()->create([
            'role' => 'patient',
            'name' => 'Sandbox Patient',
            'email' => 'sandbox-patient@example.test',
            'phone' => '01700000000',
        ]);
        $doctor = User::factory()->create(['role' => 'doctor']);
        $appointment = Appointment::create([
            'public_id' => (string) Str::ulid(),
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addDay(),
            'status' => 'awaiting_payment',
            'symptoms' => 'A sandbox gateway test appointment with sufficient details.',
            'consultation_fee' => 1000,
            'platform_fee' => 50,
            'total_amount' => 1050,
            'meeting_room' => 'medibridge-'.Str::lower(Str::random(20)),
        ]);
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'transaction_id' => 'MB-SANDBOX-001',
            'amount' => 1050,
            'currency' => 'BDT',
            'status' => 'initiated',
        ]);

        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'sessionkey' => 'sandbox-session',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/EasyCheckOut/test',
            ]),
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALIDATED',
                'tran_id' => 'MB-SANDBOX-001',
                'amount' => '1050.00',
                'currency' => 'BDT',
            ]),
        ]);

        $gateway = app(SslCommerzGateway::class);
        $session = $gateway->createSession($payment, $appointment, $patient);
        $validation = $gateway->validate('VALIDATION-001');

        $this->assertSame('https://sandbox.sslcommerz.com/EasyCheckOut/test', $session['GatewayPageURL']);
        $this->assertSame('VALIDATED', $validation['status']);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            && $request['store_id'] === 'sandbox-store'
            && $request['total_amount'] === '1050.00'
            && $request['currency'] === 'BDT'
            && $request['cus_postcode'] === '1000');
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php?')
            && str_contains($request->url(), 'val_id=VALIDATION-001')
            && str_contains($request->url(), 'store_id=sandbox-store'));
    }
}
