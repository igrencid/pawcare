<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $query = User::where('role', 'customer')->withCount(['pets', 'bookings'])->orderBy('name');
        $search = trim($data['q'] ?? '');

        if ($search !== '') {
            $query->where(function (Builder $matches) use ($search) {
                $matches->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return view('admin.customers.index', ['customers' => $query->paginate(25)->withQueryString()]);
    }
    public function show(User $customer) {
        abort_unless($customer->role === 'customer', 404);
        return view('admin.customers.show', [
            'customer' => $customer->loadCount('pets'),
            'pets' => $customer->pets()->orderBy('name')->orderBy('id')->paginate(15, ['*'], 'pet_page')->withQueryString(),
            'bookings' => $customer->bookings()->with(['service','pet'])->latest('id')->paginate(15, ['*'], 'booking_page')->withQueryString(),
        ]);
    }
}
