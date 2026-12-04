<?php

namespace App\Services;

use App\Models\GroomingReminder;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GoogleCalendarSyncService
{
    private const CALENDAR_EVENTS_URL =
        'https://www.googleapis.com/calendar/v3/calendars/primary/events';

    private const TOKEN_URL =
        'https://oauth2.googleapis.com/token';

    public function syncById(int $reminderId): void
    {
        $reminder = GroomingReminder::with([
            'pet',
            'groomingHistory.service',
        ])->find($reminderId);

        if (! $reminder || ! $reminder->pet) {
            return;
        }

        $user = User::find($reminder->pet->user_id);

        if (! $user || ! $user->google_calendar_refresh_token) {
            return;
        }

        try {
            $accessToken = $this->getAccessToken($user);

            if ($reminder->cancelled_at) {
                $this->deleteCalendarEvent($reminder, $accessToken);

                $reminder->forceFill([
                    'calendar_event_id' => null,
                    'calendar_sync_status' => 'cancelled',
                    'calendar_synced_at' => now(),
                    'calendar_sync_error' => null,
                ])->save();

                return;
            }

            $timezone = config('app.timezone', 'Asia/Jakarta');

            // Acara pengingat ditempatkan pukul 09.00 pada tanggal jatuh tempo.
            $start = $reminder->due_at
                ->copy()
                ->timezone($timezone)
                ->setTime(9, 0);

            // Pengingat yang sudah lewat tetap terlihat di PawCare,
            // tetapi tidak dibuat menjadi acara baru di kalender.
            if ($start->isPast()) {
                $reminder->forceFill([
                    'calendar_sync_status' => 'overdue',
                    'calendar_sync_error' => null,
                ])->save();

                return;
            }

            $petName = $reminder->pet->name ?? 'hewan peliharaan';
            $serviceName = $reminder->groomingHistory?->service?->name
                ?? 'Grooming';

            // ID tetap supaya sinkronisasi ulang tidak membuat acara ganda.
            $eventId = $reminder->calendar_event_id
                ?: hash('sha256', 'pawcare-grooming-reminder-'.$reminder->id);

            $end = $start->copy()->addMinutes(30);

            $event = [
                'id' => $eventId,
                'summary' => "Waktunya grooming — {$petName}",
                'description' => implode("\n", [
                    'Pengingat grooming dari PawCare.',
                    "Hewan: {$petName}",
                    "Layanan terakhir: {$serviceName}",
                    'Ini pengingat, bukan booking atau reservasi jadwal.',
                    'Buka PawCare untuk membuat booking baru.',
                    route('customer.bookings.create'),
                ]),
                'start' => [
                    'dateTime' => $start->toRfc3339String(),
                    'timeZone' => $timezone,
                ],
                'end' => [
                    'dateTime' => $end->toRfc3339String(),
                    'timeZone' => $timezone,
                ],
                'reminders' => [
                    'useDefault' => false,
                    'overrides' => [
                        ['method' => 'popup', 'minutes' => 1440],
                        ['method' => 'popup', 'minutes' => 30],
                    ],
                ],
            ];

            $eventUrl = self::CALENDAR_EVENTS_URL.'/'.rawurlencode($eventId);

            $existingEvent = Http::withToken($accessToken)
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->get($eventUrl);

            if ($existingEvent->successful()) {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->connectTimeout(3)
                    ->timeout(10)
                    ->patch($eventUrl, $event);
            } elseif ($existingEvent->status() === 404) {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->connectTimeout(3)
                    ->timeout(10)
                    ->post(self::CALENDAR_EVENTS_URL, $event);
            } else {
                $existingEvent->throw();
            }

            $response->throw();

            $reminder->forceFill([
                'calendar_event_id' => $eventId,
                'calendar_sync_status' => 'synced',
                'calendar_synced_at' => now(),
                'calendar_sync_error' => null,
            ])->save();
        } catch (Throwable $exception) {
            $reminder->forceFill([
                'calendar_sync_status' => 'failed',
                'calendar_sync_error' => Str::limit(
                    $exception->getMessage(),
                    1000
                ),
            ])->save();

            Log::warning('Sinkronisasi pengingat Google Calendar gagal.', [
                'reminder_id' => $reminder->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    public function syncForUser(User $user): void
    {
        GroomingReminder::query()
            ->whereHas('pet', fn ($query) =>
                $query->where('user_id', $user->id)
            )
            ->where(function ($query) {
                $query->whereNull('cancelled_at')
                    ->orWhereNotNull('calendar_event_id');
            })
            ->orderBy('due_at')
            ->pluck('id')
            ->each(fn ($id) => $this->syncById((int) $id));
    }

    public function disconnect(User $user): void
    {
        $refreshToken = $user->google_calendar_refresh_token;

        if ($refreshToken) {
            try {
                Http::asForm()
                    ->connectTimeout(3)
                    ->timeout(10)
                    ->post('https://oauth2.googleapis.com/revoke', [
                        'token' => $refreshToken,
                    ]);
            } catch (Throwable $exception) {
                Log::warning('Gagal mencabut token Google Calendar.', [
                    'user_id' => $user->id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $user->forceFill([
            'google_calendar_refresh_token' => null,
            'google_calendar_connected_at' => null,
        ])->save();

        // Acara yang sudah dibuat tetap berada di kalender pelanggan.
    }

    public function getAccessToken(User $user): string
    {
        $response = Http::asForm()
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(10)
            ->post(self::TOKEN_URL, [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'refresh_token' => $user->google_calendar_refresh_token,
                'grant_type' => 'refresh_token',
            ]);

        $response->throw();

        $tokenData = $response->json();

        if (empty($tokenData['access_token'])) {
            throw new \RuntimeException(
                'Google tidak memberikan access token.'
            );
        }

        if (! empty($tokenData['refresh_token'])) {
            $user->forceFill([
                'google_calendar_refresh_token' => $tokenData['refresh_token'],
            ])->save();
        }

        return $tokenData['access_token'];
    }

    private function deleteCalendarEvent(
        GroomingReminder $reminder,
        string $accessToken
    ): void {
        if (! $reminder->calendar_event_id) {
            return;
        }

        $response = Http::withToken($accessToken)
            ->connectTimeout(3)
            ->timeout(10)
            ->delete(
                self::CALENDAR_EVENTS_URL.'/'
                .rawurlencode($reminder->calendar_event_id)
            );

        // 404 berarti acara sudah tidak ada di Google Calendar.
        if ($response->status() !== 404) {
            $response->throw();
        }
    }
}
