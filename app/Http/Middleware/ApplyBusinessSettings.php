<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class ApplyBusinessSettings {
 public function handle(Request $request,Closure $next){if(!$request->is('webhooks/*','payment/midtrans/notification','internal/*')) app(\App\Services\BusinessSettings::class)->apply(true);return $next($request);}
}
