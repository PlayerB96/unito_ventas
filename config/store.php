<?php

return [
    'base_code' => env('STORE_BASE_CODE', 'Base 03'),
    'store_name' => env('STORE_NAME', 'Tienda Local'),
    'auto_refresh_minutes' => (int) env('STORE_AUTO_REFRESH_MINUTES', 5),
    'central_cache_ttl_seconds' => (int) env('CENTRAL_CACHE_TTL_SECONDS', 900),
    'enable_magnolia_rule' => (bool) env('BI_ENABLE_MAGNOLIA_RULE', false),
    // Venta: sync diario → alerta si pasan ~8 días sin sync.
    'reports_sync_alert_hours' => (int) env('REPORTS_SYNC_ALERT_HOURS', 192),
    // Ppto: carga fin de mes → alerta si pasan ~40 días sin sync.
    'reports_sync_ppto_alert_hours' => (int) env('REPORTS_SYNC_PPTO_ALERT_HOURS', 960),
];
