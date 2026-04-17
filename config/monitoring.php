<?php

return [
    'default_timeout_seconds' => 15,

    'default_expected_status_from' => 200,

    'default_expected_status_to' => 399,

    'history_retention_days' => (int) env('MONITOR_HISTORY_RETENTION_DAYS', 90),

    'history_prune_chunk_size' => (int) env('MONITOR_HISTORY_PRUNE_CHUNK_SIZE', 500),

    'interval_options' => [
        1 => 'A cada 1 minuto',
        5 => 'A cada 5 minutos',
        15 => 'A cada 15 minutos',
        30 => 'A cada 30 minutos',
        60 => 'A cada 1 hora',
        360 => 'A cada 6 horas',
        1440 => 'A cada 1 dia',
    ],

    'results_per_page' => 50,

    'request_delay_options' => [
        0    => 'Sem delay',
        100  => '100 ms',
        250  => '250 ms',
        500  => '500 ms',
        1000 => '1 segundo',
        2000 => '2 segundos',
        5000 => '5 segundos',
    ],

    'browsershot' => [
        'host' => env('BROWSERSHOT_REMOTE_HOST', 'chrome'),
        'port' => (int) env('BROWSERSHOT_REMOTE_PORT', 3000),
    ],
];
