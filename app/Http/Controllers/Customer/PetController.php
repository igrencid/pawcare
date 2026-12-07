<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;

class PetController extends Controller
{
    public function index(Request $request)
    {
        return view('customer.pets.index', [
            'pets' => $request->user()->pets()->latest()->get(),
        ]);
    }

    public function create()
    {
        return view('customer.pets.form', [
            'pet' => new Pet(),
        ]);
    }

    public function store(Request $request)
    {
        $request->user()
            ->pets()
            ->create($this->validated($request));

        return redirect()
            ->to(session()->pull('booking_return', route('customer.pets.index')))
            ->with('success', 'Data hewan berhasil disimpan.');
    }

    public function edit(Request $request, Pet $pet)
    {
        $this->authorizeOwner($request, $pet);

        return view('customer.pets.form', compact('pet'));
    }

    public function update(Request $request, Pet $pet)
    {
        $this->authorizeOwner($request, $pet);
        $data = $this->validated($request);
        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $pet, $data) {
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $this->authorizeOwner($request, $locked);
            $locked->fill($data);
            if ($locked->isDirty(['species','cat_class','coat_type','weight_kg']) && $locked->bookings()->whereIn('status',['pending','confirmed','checked_in','in_progress'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['species'=>'Jenis, kategori, berat dan bulu hewan tidak dapat diubah selama booking aktif. Hubungi pengelola jika perlu koreksi.']);
            }
            $locked->save();
        }, 3);

        return redirect()
            ->to(session()->pull('booking_return', route('customer.pets.index')))
            ->with('success', 'Data hewan berhasil diperbarui.');
    }

    public function destroy(Request $request, Pet $pet)
    {
        $this->authorizeOwner($request, $pet);
        \Illuminate\Support\Facades\DB::transaction(function () use ($pet) {
            $locked = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();
            if (\App\Models\Booking::where('pet_id',$locked->id)->whereIn('status',['pending','confirmed','checked_in','in_progress'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['pet'=>'Hewan masih memiliki booking aktif. Selesaikan atau batalkan booking terlebih dahulu.']);
            }
            $locked->delete();
        }, 3);

        return redirect()
            ->route('customer.pets.index')
            ->with('success', 'Data hewan berhasil dihapus.');
    }

    private function authorizeOwner(Request $request, Pet $pet): void
    {
        abort_unless($pet->user_id === $request->user()->id, 404);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', 'in:Kucing,Anjing,Lainnya'],
            'cat_class' => ['required_if:species,Kucing','nullable','in:ras,nonras'],
            'coat_type' => ['required_if:species,Kucing','nullable','in:short,long'],
            'breed' => ['nullable', 'string', 'max:100'],
            'weight_kg' => ['nullable','numeric','decimal:0,2','between:0.1,200'],
            'age_years' => ['nullable', 'integer', 'between:0,30'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'grooming_interval_days' => [
                'nullable',
                'integer',
                'between:1,365',
            ],

            'avatar_config' => ['nullable', 'array:color,animation,outfit'],
            'avatar_config.color' => [
                'nullable',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
            'avatar_config.animation' => [
                'nullable',
                'in:idle,happy,sleep,dance,eat',
            ],
            'avatar_config.outfit' => ['nullable', 'array:head,eyes,neck,body'],
            'avatar_config.outfit.head' => [
                'nullable',
                'in:none,party_hat,crown,santa,bow',
            ],
            'avatar_config.outfit.eyes' => [
                'nullable',
                'in:none,sunglasses,round_glasses',
            ],
            'avatar_config.outfit.neck' => [
                'nullable',
                'in:none,scarf,bowtie',
            ],
            'avatar_config.outfit.body' => [
                'nullable',
                'in:none,shirt,cape,hoodie,pajamas',
            ],
        ]);
    }
}