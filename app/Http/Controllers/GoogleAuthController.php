<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret') || ! config('services.google.redirect')) {
            return redirect()->route('login')->with('error', 'Login Google belum dikonfigurasi. Gunakan email dan kata sandi untuk sementara.');
        }

        return Socialite::driver('google')->scopes(['openid', 'email', 'profile'])->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->with('error', 'Login Google tidak berhasil. Silakan coba lagi.');
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower((string) $googleUser->getEmail());
        $emailVerified = filter_var($googleUser->user['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($googleId === '' || $email === '' || ! $emailVerified) {
            return redirect()->route('login')->with('error', 'Google harus memberikan email yang valid dan terverifikasi.');
        }

        $user = DB::transaction(function () use ($googleId, $email, $googleUser) {
            $user = User::where('google_id', $googleId)->lockForUpdate()->first();

            if (! $user) {
                $user = User::where('email', $email)->lockForUpdate()->first();

                if ($user?->isAdmin()) {
                    return null;
                }

                if ($user && $user->google_id && ! hash_equals($user->google_id, $googleId)) {
                    return null;
                }

                if (! $user) {
                    $user = User::create([
                        'name' => $googleUser->getName() ?: Str::before($email, '@'),
                        'email' => $email,
                        'password' => Str::random(64),
                        'role' => 'customer',
                        'google_id' => $googleId,
                        'email_verified_at' => now(),
                    ]);
                } else {
                    $user->forceFill([
                        'google_id' => $googleId,
                        'email_verified_at' => $user->email_verified_at ?? now(),
                    ])->save();
                }
            }

            return $user->isAdmin() ? null : $user;
        }, 3);

        if (! $user) {
            return redirect()->route('login')->with('error', 'Akun ini tidak dapat digunakan untuk login Google. Gunakan akun pelanggan atau login admin dengan kata sandi.');
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->intended(route('customer.dashboard'))
            ->with('success', 'Berhasil masuk dengan Google.');
    }
}
