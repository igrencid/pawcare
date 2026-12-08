@if(app(\App\Services\InvoiceService::class)->available($booking))

    <section class="panel" style="margin:16px 0;padding:20px">

        <h2 style="margin:0 0 8px;font-size:18px;color:#173b31">
            Invoice pembayaran
        </h2>

        <p style="margin:0 0 4px;font-weight:600">
            {{ app(\App\Services\InvoiceService::class)
                ->number($booking) }}
        </p>

        <p style="margin:0 0 16px;color:#64776e;font-size:13px">
            Lihat atau unduh bukti pembayaran reservasi Anda.
        </p>

        <div style="display:flex;flex-wrap:wrap;gap:10px">

            <a class="button button-quiet"
               href="{{ route($invoiceRoute, $booking) }}"
               target="_blank"
               rel="noopener">
                Lihat invoice
            </a>

            <a class="button"
               href="{{ route(
                   $invoiceRoute,
                   ['booking' => $booking, 'download' => 1]
               ) }}">
                Unduh PDF
            </a>

        </div>

    </section>

@endif
