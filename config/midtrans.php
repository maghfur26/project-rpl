<?php

return [

    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    'server_key' => env('MIDTRANS_SERVER_KEY'),

    'sandbox' => env('MIDTRANS_SANDBOX', true),

    'base_url' => env('MIDTRANS_BASE_URL', 'https://app.sandbox.midtrans.com'),

];
