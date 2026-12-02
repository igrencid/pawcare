<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Login Google gagal. Coba lagi.']);
        }

        $email = $googleUser->getEmail();
        $googleData = $googleUser->user ?? [];
        $emailVerified = filter_var($googleData['email_verified'] ?? $googleData['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $email || ! $emailVerified || ! $googleUser->getId()) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Email Google belum terverifikasi.']);
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if ($user && $user->role !== 'customer') {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Akun admin tidak bisa masuk menggunakan Google.']);
        }

        if (! $user) {
            $user = User::where('email', $email)->first();

            if ($user && $user->role !== 'customer') {
                return redirect()
                    ->route('login')
                    ->withErrors(['email' => 'Akun admin harus masuk melalui halaman login admin.']);
            }

            if ($user && $user->google_id && $user->google_id !== $googleUser->getId()) {
                return redirect()
                    ->route('login')
                    ->withErrors(['email' => 'Akun ini sudah terhubung ke akun Google lain.']);
            }

            if ($user) {
                // Matching an email alone must not link a password account to an OAuth identity.
                return redirect()->route('login')->withErrors(['email' => 'Akun dengan email ini sudah terdaftar. Masuk menggunakan kata sandi atau gunakan fitur lupa kata sandi.']);
            } else {
                $user = User::create([
                    'name' => $googleUser->getName() ?: 'Pelanggan PawCare',
                    'email' => $email,
                    'google_id' => $googleUser->getId(),
                    'password' => Hash::make(Str::random(64)),
                    'email_verified_at' => now(),
                    'role' => 'customer',
                ]);
            }
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended(route('customer.dashboard'));
    }
}
