<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\GoogleIntegration;
use App\Models\User;
use App\Services\GoogleMeetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class GoogleMeetServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_calendar_event_and_persists_the_google_meet_link(): void
    {
        config([
            'services.google.client_id' => 'calendar-client.apps.googleusercontent.com',
            'services.google.client_secret' => 'calendar-secret',
            'services.google.calendar_id' => 'primary',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $patient = User::factory()->create(['role' => 'patient', 'email' => 'patient@example.test']);
        $doctor = User::factory()->create(['role' => 'doctor', 'email' => 'doctor@example.test']);
        GoogleIntegration::create([
            'provider' => 'google',
            'connected_by' => $admin->id,
            'account_email' => 'clinic@example.test',
            'access_token' => 'encrypted-by-model-cast',
            'refresh_token' => 'refresh-token',
            'expires_at' => now()->addHour(),
            'scopes' => ['https://www.googleapis.com/auth/calendar.events'],
        ]);
        $appointment = Appointment::create([
            'public_id' => (string) Str::ulid(),
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addDay()->seconds(0),
            'duration_minutes' => 30,
            'status' => 'confirmed',
            'symptoms' => 'Symptoms must never be included in the external Calendar event.',
            'consultation_fee' => 1000,
            'platform_fee' => 50,
            'total_amount' => 1050,
            'meeting_room' => 'medibridge-'.Str::lower(Str::random(20)),
        ]);

        Http::fake([
            'https://www.googleapis.com/calendar/v3/calendars/primary/events*' => Http::response([
                'id' => 'calendar-event-123',
                'hangoutLink' => 'https://meet.google.com/abc-defg-hij',
                'conferenceData' => ['createRequest' => ['status' => ['statusCode' => 'success']]],
            ]),
        ]);

        $meetingUrl = app(GoogleMeetService::class)->ensureMeeting($appointment);

        $this->assertSame('https://meet.google.com/abc-defg-hij', $meetingUrl);
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'meeting_provider' => 'google_meet',
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
            'google_event_id' => 'calendar-event-123',
        ]);
        Http::assertSent(function (Request $request): bool {
            $payload = $request->data();

            return str_starts_with($request->url(), 'https://www.googleapis.com/calendar/v3/calendars/primary/events?')
                && str_contains($request->url(), 'conferenceDataVersion=1')
                && str_contains($request->url(), 'sendUpdates=all')
                && data_get($payload, 'conferenceData.createRequest.conferenceSolutionKey.type') === 'hangoutsMeet'
                && data_get($payload, 'attendees.0.email') === 'patient@example.test'
                && data_get($payload, 'attendees.1.email') === 'doctor@example.test'
                && ! str_contains((string) data_get($payload, 'description'), 'Symptoms must never');
        });
    }
}
