<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AppointmentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_book_a_verified_doctor_with_server_calculated_fees(): void
    {
        [$patient, $doctor] = $this->users();

        $response = $this->actingAs($patient)->post(route('appointments.store', $doctor), [
            'scheduled_at' => now()->addDay()->seconds(0)->toDateTimeString(),
            'symptoms' => 'A persistent cough for the last two weeks and mild fatigue.',
        ]);

        $appointment = Appointment::first();
        $response->assertRedirect(route('appointments.show', $appointment));
        $this->assertSame('awaiting_payment', $appointment->status);
        $this->assertEquals(1000, $appointment->consultation_fee);
        $this->assertEquals(50, $appointment->platform_fee);
        $this->assertEquals(1050, $appointment->total_amount);
        $this->assertStringStartsWith('medibridge-', $appointment->meeting_room);
    }

    public function test_doctor_account_cannot_create_a_patient_booking(): void
    {
        [, $doctor] = $this->users();

        $this->actingAs($doctor)->post(route('appointments.store', $doctor), [
            'scheduled_at' => now()->addDay()->toDateTimeString(),
            'symptoms' => 'This request should not be accepted by the application.',
        ])->assertForbidden();
    }

    public function test_only_paid_appointment_participants_can_open_the_meeting(): void
    {
        [$patient, $doctor] = $this->users();
        $stranger = User::factory()->create(['role' => 'patient']);
        $appointment = $this->appointment($patient, $doctor, 'confirmed');

        Payment::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'transaction_id' => 'MBTESTMEETING0001',
            'amount' => $appointment->total_amount,
            'currency' => 'BDT',
            'status' => 'paid',
            'validated_at' => now(),
        ]);
        $appointment->update(['meeting_url' => 'https://meet.google.com/abc-defg-hij']);

        $this->actingAs($patient)->get(route('meetings.show', $appointment))->assertRedirect('https://meet.google.com/abc-defg-hij');
        $this->actingAs($doctor)->get(route('meetings.show', $appointment))->assertRedirect('https://meet.google.com/abc-defg-hij');
        $this->actingAs($stranger)->get(route('meetings.show', $appointment))->assertForbidden();
    }

    public function test_unpaid_appointment_cannot_open_a_meeting(): void
    {
        [$patient, $doctor] = $this->users();
        $appointment = $this->appointment($patient, $doctor, 'awaiting_payment');

        $this->actingAs($patient)->get(route('meetings.show', $appointment))->assertForbidden();
    }

    public function test_demo_checkout_confirms_the_booking_and_posts_the_ledger(): void
    {
        [$patient, $doctor] = $this->users();
        $appointment = $this->appointment($patient, $doctor, 'awaiting_payment');

        $this->actingAs($patient)
            ->post(route('payments.start', $appointment))
            ->assertRedirect(route('payments.demo', $appointment));

        $this->assertDatabaseHas('payments', ['appointment_id' => $appointment->id, 'status' => 'initiated']);

        $this->actingAs($patient)
            ->post(route('payments.demo.complete', $appointment))
            ->assertRedirect(route('appointments.show', $appointment));

        $this->assertDatabaseHas('payments', ['appointment_id' => $appointment->id, 'status' => 'paid']);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'confirmed']);
        $this->assertDatabaseCount('ledger_entries', 3);
    }

    private function users(): array
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $doctor = User::factory()->create(['role' => 'doctor']);
        DoctorProfile::create([
            'user_id' => $doctor->id,
            'specialty' => 'General Medicine',
            'qualification' => 'MBBS',
            'license_number' => 'BMDC-TEST-'.$doctor->id,
            'consultation_fee' => 1000,
            'languages' => ['Bangla'],
            'is_available' => true,
            'is_verified' => true,
        ]);

        return [$patient, $doctor];
    }

    private function appointment(User $patient, User $doctor, string $status): Appointment
    {
        return Appointment::create([
            'public_id' => (string) Str::ulid(),
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addMinutes(10),
            'status' => $status,
            'symptoms' => 'A detailed appointment note for authorization testing.',
            'consultation_fee' => 1000,
            'platform_fee' => 50,
            'total_amount' => 1050,
            'meeting_room' => 'medibridge-test-'.strtolower(Str::random(16)),
        ]);
    }
}
