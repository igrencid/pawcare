<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Midtrans API Keys
    |--------------------------------------------------------------------------
    |
    | Gunakan kredensial dari Midtrans Sandbox.
    | Server Key untuk transaksi Snap.
    | Signature Secret Key untuk verifikasi notifikasi webhook.
    |
    */

    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'signature_key' => env('MIDTRANS_SIGNATURE_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Midtrans Environment
    |--------------------------------------------------------------------------
    |
    | false = Sandbox
    | true  = Production
    |
    */

    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
];