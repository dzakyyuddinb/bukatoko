<?php

return [
    'server_key' => trim((string) env('MIDTRANS_SERVER_KEY', '')),
    'client_key' => trim((string) env('MIDTRANS_CLIENT_KEY', '')),
    'signature_key' => trim((string) env('MIDTRANS_SIGNATURE_KEY', '')),
    'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
];
