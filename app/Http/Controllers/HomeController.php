<?php

namespace App\Http\Controllers;

use App\Models\Service;

class HomeController extends Controller
{
    public function index(\Illuminate\Http\Request $request) {
        if ($request->user()?->role === 'customer') {
            return app(\App\Http\Controllers\Customer\DashboardController::class)($request);
        }
        $services = Service::where('is_active', true)->orderBy('price')->get();
        $groups = $services->groupBy(fn(Service $service) => $service->isDayCare() ? 'day_care' : $service->type);
        $business = app(\App\Services\BusinessSettings::class)->values();
        $rating = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('service_reviews')) {
            $rating = \Illuminate\Support\Facades\DB::table('service_reviews as r')->join('bookings as b','b.id','=','r.booking_id')->where('b.status','completed')->whereIn('r.service_id',$services->pluck('id'))->selectRaw('COUNT(*) as total, AVG(r.rating) as average')->first();
        }
        return view('home', compact('groups','business','rating'));
    }
    public function services(\Illuminate\Http\Request $request) {
        $type = $request->query('type');
        abort_if($type !== null && !in_array($type, ['pet_hotel', 'grooming', 'day_care', 'overnight'], true), 404);
        $services=Service::where('is_active', true)->when(in_array($type,['pet_hotel','overnight','day_care'],true), fn($q) => $q->where('type','pet_hotel'))->when($type === 'grooming', fn($q) => $q->where('type','grooming'))->orderBy('type')->orderBy('price')->orderBy('id')->get();
        if ($type === 'day_care') $services = $services->filter(fn(Service $s) => $s->isDayCare())->values();
        // Preserve the legacy pet_hotel filter (all boarding, including Day Care).
        if ($type === 'overnight') $services = $services->reject(fn(Service $s) => $s->isDayCare())->values();
        $ratings=\Illuminate\Support\Facades\Schema::hasTable('service_reviews')?\Illuminate\Support\Facades\DB::table('service_reviews as r')->join('bookings as b','b.id','=','r.booking_id')->where('b.status','completed')->whereIn('r.service_id',$services->pluck('id'))->selectRaw('r.service_id, COUNT(*) as total, AVG(r.rating) as average')->groupBy('r.service_id')->get()->keyBy('service_id'):collect();
        return view('services.index', compact('services','ratings'));
    }
}
