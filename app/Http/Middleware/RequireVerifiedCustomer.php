<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireVerifiedCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return $next($request);
        }

        $message = 'Verifikasi email akun terlebih dahulu. Tautan verifikasi dapat diminta dari dashboard.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()->route('customer.dashboard')->with('error', $message);
    }
}
