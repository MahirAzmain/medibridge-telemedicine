<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\GoogleMeetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class GoogleIntegrationController extends Controller
{
    public function connect(Request $request, GoogleMeetService $google): RedirectResponse
    {
        $this->authorizeAdmin($request);

        if (! $google->isConfigured()) {
            return back()->with('error', 'Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET before connecting Calendar.');
        }

        $state = Str::random(64);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away($google->authorizationUrl($state));
    }

    public function callback(Request $request, GoogleMeetService $google): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $expectedState = (string) $request->session()->pull('google_oauth_state');
        $actualState = (string) $request->input('state');

        abort_unless($expectedState !== '' && $actualState !== '' && hash_equals($expectedState, $actualState), 419);

        if ($request->filled('error')) {
            return redirect()->route('admin.dashboard')->with('error', 'Google Calendar authorization was cancelled.');
        }

        $request->validate(['code' => ['required', 'string']]);

        try {
            $integration = $google->connect((string) $request->input('code'), $request->user());

            return redirect()->route('admin.dashboard')->with('success', 'Google Calendar connected'.($integration->account_email ? ' as '.$integration->account_email : '').'.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('admin.dashboard')->with('error', 'Google Calendar could not be connected. Check the OAuth redirect URI and credentials.');
        }
    }

    public function disconnect(Request $request, GoogleMeetService $google): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $google->disconnect();

        return redirect()->route('admin.dashboard')->with('success', 'Google Calendar disconnected. Existing Meet links remain on their appointments.');
    }

    public function createMeeting(Request $request, Appointment $appointment, GoogleMeetService $google): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_unless($appointment->isPaid(), 422);

        try {
            $meetingUrl = $google->ensureMeeting($appointment);

            return back()->with($meetingUrl ? 'success' : 'error', $meetingUrl
                ? 'Google Meet link created and invitations sent.'
                : 'Google is not connected or the conference is still being prepared.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Google Meet could not be created. Review the Calendar connection and API logs.');
        }
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }
}
