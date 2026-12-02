<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    public function index()
    {
        return view('admin.staff.index', [
            'staff' => User::where('role', 'admin')->orderBy('name')->paginate(25),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:10', 'confirmed', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'admin',
        ]);

        return redirect()->route('admin.staff.index')->with('success', 'Akun pengelola berhasil dibuat.');
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($staff->role === 'admin', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:10', 'confirmed', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/'],
        ]);

        $staff->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);
        if (! empty($data['password'])) {
            $staff->password = Hash::make($data['password']);
        }
        $staff->save();

        return redirect()->route('admin.staff.index')->with('success', 'Akun pengelola diperbarui.');
    }

    public function destroy(Request $request, User $staff)
    {
        abort_unless($staff->role === 'admin', 404);
        abort_if($staff->is($request->user()), 422, 'Akun yang sedang digunakan tidak dapat dihapus.');
        abort_if(in_array((string)$staff->id, config('pawcare_access.staff_manager_ids', []), true), 422, 'Akun pengelola utama harus dipindahkan hak aksesnya melalui konfigurasi terlebih dahulu.');
        abort_if(\Illuminate\Support\Facades\DB::table('monitoring_updates')->where('user_id', $staff->id)->orWhere('resolved_by', $staff->id)->exists(), 422, 'Akun memiliki riwayat monitoring dan tidak dapat dihapus.');

        DB::transaction(function () use ($staff) {
            $admins = User::where('role', 'admin')->orderBy('id')->lockForUpdate()->get();
            abort_if($admins->count() <= 1, 422, 'Admin terakhir tidak dapat dihapus.');
            $staff->delete();
        }, 3);

        return redirect()->route('admin.staff.index')->with('success', 'Akun pengelola dihapus.');
    }
}
