<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [
                'required',
                'confirmed',
                Password::min(10)->mixedCase()->numbers(),
            ],
        ]);

        $user = User::create([...$data, 'role' => 'customer']);

        Auth::login($user);
        $request->session()->regenerate();
        if(config('pawcare_v9.auto_verify_email')) { try { $user->sendEmailVerificationNotification(); } catch(\Throwable $e) { \Illuminate\Support\Facades\Log::warning('Registration verification email failed',['exception'=>get_class($e)]); } }

        return redirect()->intended(route('customer.dashboard'))
            ->with('success', 'Akun berhasil dibuat. Lengkapi data hewan untuk mulai booking.');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'customer-login|' . Str::lower($data['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()
                ->withErrors([
                    'email' => 'Terlalu banyak percobaan. Coba lagi dalam '
                        . RateLimiter::availableIn($key) . ' detik.',
                ])
                ->onlyInput('email');
        }

        if (! Auth::attempt([...$data, 'role' => 'customer'], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user || $user->role !== 'customer') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('customer.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('success', 'Anda sudah keluar dari PawCare.');
    }
}
