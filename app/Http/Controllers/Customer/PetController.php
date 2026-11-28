<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;

class PetController extends Controller
{
    public function index(Request $request) { return view('customer.pets.index', ['pets' => $request->user()->pets()->latest()->get()]); }
    public function create() { return view('customer.pets.form', ['pet' => new Pet()]); }
    public function store(Request $request) { $request->user()->pets()->create($this->validated($request)); return redirect()->route('customer.pets.index')->with('success', 'Data hewan berhasil disimpan.'); }
    public function edit(Request $request, Pet $pet) { $this->authorizeOwner($request, $pet); return view('customer.pets.form', compact('pet')); }
    public function update(Request $request, Pet $pet) { $this->authorizeOwner($request, $pet); $pet->update($this->validated($request)); return redirect()->route('customer.pets.index')->with('success', 'Data hewan berhasil diperbarui.'); }
    public function destroy(Request $request, Pet $pet) { $this->authorizeOwner($request, $pet); abort_if($pet->bookings()->exists(), 422, 'Profil ini memiliki riwayat booking dan tidak dapat dihapus.'); $pet->delete(); return back()->with('success', 'Data hewan dihapus.'); }
    private function authorizeOwner(Request $request, Pet $pet): void { abort_unless($pet->user_id === $request->user()->id, 404); }
    private function validated(Request $request): array { return $request->validate(['name' => ['required', 'string', 'max:100'], 'species' => ['required', 'in:Kucing,Anjing,Lainnya'], 'breed' => ['nullable', 'string', 'max:100'], 'age_years' => ['nullable', 'integer', 'between:0,30'], 'notes' => ['nullable', 'string', 'max:2000'], 'grooming_interval_days' => ['nullable', 'integer', 'between:1,365']]); }
}
