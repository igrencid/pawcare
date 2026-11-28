<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if ($user && $user->role !== $role) {
            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard')->with('error', 'Akun admin tidak dapat membuka portal pelanggan.');
            }

            if ($user->role === 'customer') {
                return redirect()->route('customer.dashboard')->with('error', 'Halaman tersebut hanya tersedia untuk admin.');
            }
        }

        abort_unless($user && $user->role === $role, 403, 'Anda tidak memiliki akses ke halaman ini.');
        return $next($request);
    }
}
