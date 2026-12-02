<?php

namespace App\Http\Controllers;

use App\Models\Service;

class HomeController extends Controller
{
    public function index() { return view('home', ['services' => Service::where('is_active', true)->orderBy('type')->get()]); }
    public function services(\Illuminate\Http\Request $request) {
        $type = $request->query('type');
        abort_if($type !== null && !in_array($type, ['pet_hotel', 'grooming'], true), 404);
        return view('services.index', ['services' => Service::where('is_active', true)->when(in_array($type,['pet_hotel','grooming'],true), fn($q) => $q->where('type',$type))->orderBy('type')->orderBy('price')->orderBy('id')->get()]);
    }
}
