<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\GoogleCalendarSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class GoogleCalendarController extends Controller
{
    private const AUTH_URL =
        'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL =
        'https://oauth2.googleapis.com/token';

    private const CALENDAR_SCOPE =
        'https://www.googleapis.com/auth/calendar.events.owned';

    public function connect(Request $request)
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = config('services.google.calendar_redirect');

        if (! $clientId || ! $clientSecret || ! $redirectUri) {
            return redirect()
                ->route('customer.reminders.index')
                ->with('error', 'Konfigurasi Google Calendar belum lengkap.');
        }

        $state = Str::random(48);
        $request->session()->put('google_calendar_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::CALENDAR_SCOPE,
            'access_type' => 'offline',
            'include_granted_scopes' => 'true',
            'prompt' => 'consent select_account',
            'state' => $state,
        ]);

        return redirect()->away(self::AUTH_URL.'?'.$query);
    }

    public function callback(
        Request $request,
        GoogleCalendarSyncService $calendarSync
    ) {
        if ($request->filled('error')) {
            return redirect()
                ->route('customer.reminders.index')
                ->with('error', 'Izin Google Calendar tidak diberikan.');
        }

        $expectedState = (string) $request->session()
            ->pull('google_calendar_oauth_state');

        $receivedState = (string) $request->query('state');

        if (
            $expectedState === ''
            || ! hash_equals($expectedState, $receivedState)
        ) {
            abort(403, 'Sesi Google Calendar tidak valid. Coba hubungkan ulang.');
        }

        if (! $request->filled('code')) {
            return redirect()
                ->route('customer.reminders.index')
                ->with('error', 'Kode otorisasi Google tidak ditemukan.');
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(15)
                ->post(self::TOKEN_URL, [
                    'code' => $request->query('code'),
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'redirect_uri' => config('services.google.calendar_redirect'),
                    'grant_type' => 'authorization_code',
                ]);

            $response->throw();

            $tokenData = $response->json();

            if (! empty($tokenData['error'])) {
                throw new \RuntimeException(
                    'Google menolak koneksi Google Calendar.'
                );
            }

            $user = $request->user();
            $refreshToken = $tokenData['refresh_token']
                ?? $user->google_calendar_refresh_token;

            if (! $refreshToken) {
                throw new \RuntimeException(
                    'Google tidak memberikan refresh token. Cabut akses PawCare di akun Google, lalu coba hubungkan ulang.'
                );
            }

            $user->forceFill([
                'google_calendar_refresh_token' => $refreshToken,
                'google_calendar_connected_at' => now(),
            ])->save();

            // Sinkronkan pengingat yang sudah ada dan belum dibatalkan.
            $calendarSync->syncForUser($user);
            app(\App\Services\PersonalCalendarSync::class)->syncForUser($user);

            return redirect()
                ->route('customer.reminders.index')
                ->with('success', 'Google Calendar berhasil dihubungkan.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('customer.reminders.index')
                ->with(
                    'error',
                    'Google Calendar belum berhasil dihubungkan. Periksa konfigurasi OAuth lalu coba lagi.'
                );
        }
    }

    public function sync(
        Request $request,
        GoogleCalendarSyncService $calendarSync
    ) {
        abort_unless(
            $request->user()->google_calendar_refresh_token,
            422,
            'Hubungkan Google Calendar terlebih dahulu.'
        );

        $calendarSync->syncForUser($request->user());
        app(\App\Services\PersonalCalendarSync::class)->syncForUser($request->user());

        return back()->with(
            'success',
            'Sinkronisasi pengingat Google Calendar selesai dicoba.'
        );
    }

    public function disconnect(
        Request $request,
        GoogleCalendarSyncService $calendarSync
    ) {
        $calendarSync->disconnect($request->user());

        return redirect()
            ->route('customer.reminders.index')
            ->with(
                'success',
                'Google Calendar sudah diputus. Acara yang terlanjur dibuat tetap berada di kalender.'
            );
    }
}
