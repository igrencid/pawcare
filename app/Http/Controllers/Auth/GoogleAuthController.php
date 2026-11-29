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
            return redirect('/masuk')
                ->withErrors(['email' => 'Login Google gagal. Coba lagi.']);
        }

        $email = $googleUser->getEmail();
        $googleData = $googleUser->user ?? [];
        $emailVerified = (bool) (
            $googleData['email_verified']
            ?? $googleData['verified_email']
            ?? false
        );

        if (!$email || !$emailVerified) {
            return redirect('/masuk')
                ->withErrors(['email' => 'Email Google belum terverifikasi.']);
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if (!$user) {
            $user = User::where('email', $email)->first();

            if ($user) {
                $user->google_id = $googleUser->getId();
                $user->save();
            } else {
                $user = new User();
                $user->name = $googleUser->getName() ?: 'Pelanggan PawCare';
                $user->email = $email;
                $user->google_id = $googleUser->getId();
                $user->password = Hash::make(Str::random(64));
                $user->email_verified_at = now();
                $user->save();
            }
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended('/');
    }
}
