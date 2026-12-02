@extends('layouts.app')

@section('title', 'Data pelanggan')

@section('content')
<style>
    .customer-admin-page .filter-bar {
        display: grid;
        grid-template-columns: minmax(320px, 1fr) auto auto;
        align-items: end;
        gap: 14px;
        padding: 20px;
        margin-bottom: 20px;
        border: 1px solid #e8ece9;
        border-radius: 18px;
        background: #fff;
    }

    .customer-admin-page .filter-bar label {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
        color: #53665c;
        font-weight: 600;
    }

    .customer-admin-page .filter-bar input[type="search"] {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        height: 48px;
        padding: 0 14px;
        border: 1px solid #dce4df;
        border-radius: 12px;
        background: #fff;
        color: #1f3a30;
        font: inherit;
    }

    .customer-admin-page .filter-bar input[type="search"]:focus {
        outline: none;
        border-color: #2b7355;
        box-shadow: 0 0 0 3px rgba(43, 115, 85, .12);
    }

    .customer-admin-page .filter-bar .button {
        min-height: 48px;
        white-space: nowrap;
    }

    .customer-admin-page .filter-reset {
        align-self: center;
        white-space: nowrap;
    }

    @media (max-width: 640px) {
        .customer-admin-page .filter-bar {
            grid-template-columns: 1fr;
            padding: 16px;
        }

        .customer-admin-page .filter-bar .button {
            width: 100%;
        }
    }
</style>

<div class="customer-admin-page">
    <div class="page-heading">
        <div>
            <span class="eyebrow">Data pengguna</span>
            <h1>Pelanggan</h1>
            <p>Informasi pelanggan dan profil hewan tersimpan di satu tempat.</p>
        </div>
    </div>

    <div class="table-filter">
        <form class="filter-bar" method="get">
            <label>
                Cari pelanggan
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Nama, email, atau telepon"
                >
            </label>

            <button class="button button-small" type="submit">Cari</button>

            @if (request()->filled('q'))
                <a class="text-link filter-reset" href="{{ route('admin.customers.index') }}">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Hewan</th>
                        <th>Booking</th>
                        <th>Terdaftar</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>{{ $customer->name }}</td>
                            <td>{{ $customer->email }}</td>
                            <td>{{ $customer->phone ?: '—' }}</td>
                            <td>{{ $customer->pets_count }}</td>
                            <td>{{ $customer->bookings_count }}</td>
                            <td>{{ $customer->created_at->format('d M Y') }}</td>
                            <td>
                                <a class="text-link" href="{{ route('admin.customers.show', $customer) }}">
                                    Detail →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table-empty">
                                {{ request()->filled('q') ? 'Tidak ada pelanggan yang cocok dengan pencarian.' : 'Belum ada pelanggan terdaftar.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $customers->links() }}</div>
    </section>
</div>
@endsection