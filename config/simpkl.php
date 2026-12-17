<?php

return [
    'absen_batas_masuk' => env('ABSEN_BATAS_MASUK', '08:15'),
    'absen_jam_pulang' => env('ABSEN_JAM_PULANG', '16:00'),
    'waha_env_path' => env('WAHA_ENV_PATH', 'C:\\SIMPKL-WAHA\\.env'),
    'wa_pulang' => [
        'enabled' => env('WAHA_PULANG_ENABLED', false),
        'url' => env('WAHA_URL', 'http://127.0.0.1:3000'),
        'api_key' => env('WAHA_API_KEY', ''),
        'session' => env('WAHA_SESSION', 'default'),
    ],
    'wa' => [
        'driver' => env('WHATSAPP_DRIVER', 'log'),
        'token' => env('WHATSAPP_ACCESS_TOKEN', ''),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),
        'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'id'),
        'templates' => [
            'pengajuan' => env('WHATSAPP_TEMPLATE_PENGAJUAN', 'simpkl_pengajuan_tercatat'),
            'diterima' => env('WHATSAPP_TEMPLATE_DITERIMA', 'simpkl_diterima'),
            'ditolak' => env('WHATSAPP_TEMPLATE_DITOLAK', 'simpkl_ditolak'),
            'revisi' => env('WHATSAPP_TEMPLATE_REVISI', 'simpkl_revisi'),
        ],
    ],
];
