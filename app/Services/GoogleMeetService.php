<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\GoogleIntegration;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleMeetService
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    private const CALENDAR_API = 'https://www.googleapis.com/calendar/v3';

    public function isConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function isConnected(): bool
    {
        return GoogleIntegration::where('provider', 'google')->whereNotNull('refresh_token')->exists();
    }

    public function authorizationUrl(string $state): string
    {
        $this->ensureConfigured();

        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'scope' => implode(' ', [
                'openid',
                'email',
                'https://www.googleapis.com/auth/calendar.events',
            ]),
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function connect(string $code, User $admin): GoogleIntegration
    {
        $this->ensureConfigured();

        $response = Http::asForm()->timeout(30)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]);
        $response->throw();
        $tokens = $response->json();

        if (empty($tokens['access_token'])) {
            throw new RuntimeException('Google did not return an access token.');
        }

        $accountEmail = Http::withToken($tokens['access_token'])
            ->timeout(20)
            ->get(self::USERINFO_URL)
            ->json('email');

        $existing = GoogleIntegration::where('provider', 'google')->first();

        return GoogleIntegration::updateOrCreate(['provider' => 'google'], [
            'connected_by' => $admin->id,
            'account_email' => $accountEmail,
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'] ?? $existing?->refresh_token,
            'expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'scopes' => explode(' ', (string) ($tokens['scope'] ?? '')),
        ]);
    }

    public function disconnect(): void
    {
        $integration = GoogleIntegration::where('provider', 'google')->first();
        if (! $integration) {
            return;
        }

        $token = $integration->refresh_token ?: $integration->access_token;
        Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/revoke', ['token' => $token]);
        $integration->delete();
    }

    public function ensureMeeting(Appointment $appointment): ?string
    {
        if ($appointment->meeting_url) {
            return $appointment->meeting_url;
        }

        $integration = GoogleIntegration::where('provider', 'google')->first();
        if (! $integration?->refresh_token) {
            return null;
        }

        $appointment->loadMissing(['patient', 'doctor']);
        $token = $this->accessToken($integration);

        if ($appointment->google_event_id) {
            $event = $this->getEvent($token, $appointment->google_event_id);
        } else {
            $event = $this->createEvent($token, $appointment);
            $appointment->update(['google_event_id' => $event['id'] ?? null]);
        }

        $meetingUrl = $this->extractMeetingUrl($event);

        if ($meetingUrl) {
            $appointment->update([
                'meeting_provider' => 'google_meet',
                'meeting_url' => $meetingUrl,
                'meeting_enabled_at' => now(),
            ]);
        }

        return $meetingUrl;
    }

    private function createEvent(string $token, Appointment $appointment): array
    {
        $calendarId = rawurlencode((string) config('services.google.calendar_id', 'primary'));
        $response = Http::withToken($token)->acceptJson()->timeout(30)->post(
            self::CALENDAR_API.'/calendars/'.$calendarId.'/events?conferenceDataVersion=1&sendUpdates=all',
            [
                'summary' => 'MediBridge consultation — '.$appointment->doctor->name,
                'description' => 'Secure MediBridge video consultation. Open your MediBridge dashboard for appointment details.',
                'start' => [
                    'dateTime' => $appointment->scheduled_at->toIso8601String(),
                    'timeZone' => 'Asia/Dhaka',
                ],
                'end' => [
                    'dateTime' => $appointment->scheduled_at->copy()->addMinutes($appointment->duration_minutes)->toIso8601String(),
                    'timeZone' => 'Asia/Dhaka',
                ],
                'attendees' => [
                    ['email' => $appointment->patient->email],
                    ['email' => $appointment->doctor->email],
                ],
                'guestsCanInviteOthers' => false,
                'guestsCanModify' => false,
                'conferenceData' => [
                    'createRequest' => [
                        'requestId' => 'medibridge-'.strtolower($appointment->public_id),
                        'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                    ],
                ],
            ]
        );

        return $this->jsonOrThrow($response, 'Google Calendar could not create the consultation event.');
    }

    private function getEvent(string $token, string $eventId): array
    {
        $calendarId = rawurlencode((string) config('services.google.calendar_id', 'primary'));
        $response = Http::withToken($token)->acceptJson()->timeout(30)->get(
            self::CALENDAR_API.'/calendars/'.$calendarId.'/events/'.rawurlencode($eventId),
            ['conferenceDataVersion' => 1]
        );

        return $this->jsonOrThrow($response, 'Google Calendar could not retrieve the consultation event.');
    }

    private function accessToken(GoogleIntegration $integration): string
    {
        if ($integration->access_token && $integration->expires_at?->isAfter(now()->addMinute())) {
            return $integration->access_token;
        }

        $response = Http::asForm()->timeout(30)->post(self::TOKEN_URL, [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => $integration->refresh_token,
            'grant_type' => 'refresh_token',
        ]);
        $response->throw();
        $tokens = $response->json();

        if (empty($tokens['access_token'])) {
            throw new RuntimeException('Google could not refresh the Calendar access token.');
        }

        $integration->update([
            'access_token' => $tokens['access_token'],
            'expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
        ]);

        return $tokens['access_token'];
    }

    private function extractMeetingUrl(array $event): ?string
    {
        if (! empty($event['hangoutLink'])) {
            return $event['hangoutLink'];
        }

        foreach ($event['conferenceData']['entryPoints'] ?? [] as $entryPoint) {
            if (($entryPoint['entryPointType'] ?? null) === 'video' && ! empty($entryPoint['uri'])) {
                return $entryPoint['uri'];
            }
        }

        return null;
    }

    private function jsonOrThrow(Response $response, string $message): array
    {
        if ($response->failed()) {
            throw new RuntimeException($message.' '.$response->body());
        }

        return $response->json() ?: [];
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect_uri') ?: route('integrations.google.callback');
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google OAuth credentials are not configured.');
        }
    }
}
