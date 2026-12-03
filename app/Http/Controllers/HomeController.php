<?php

namespace App\Http\Controllers;

use App\Models\Service;

class HomeController extends Controller
{
    public function index(\Illuminate\Http\Request $request) {
        if ($request->user()?->role === 'customer') {
            return app(\App\Http\Controllers\Customer\DashboardController::class)($request);
        }
        return view('home');
    }
    public function services(\Illuminate\Http\Request $request) {
        $type = $request->query('type');
        abort_if($type !== null && !in_array($type, ['pet_hotel', 'grooming'], true), 404);
        $services=Service::where('is_active', true)->when(in_array($type,['pet_hotel','grooming'],true), fn($q) => $q->where('type',$type))->orderBy('type')->orderBy('price')->orderBy('id')->get();
        $ratings=\Illuminate\Support\Facades\Schema::hasTable('service_reviews')?\Illuminate\Support\Facades\DB::table('service_reviews')->whereIn('service_id',$services->pluck('id'))->selectRaw('service_id, COUNT(*) as total, AVG(rating) as average')->groupBy('service_id')->get()->keyBy('service_id'):collect();
        return view('services.index', compact('services','ratings'));
    }
}
