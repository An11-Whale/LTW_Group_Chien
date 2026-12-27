<?php

return [
    'page_size' => (int) env('CRM_PAGE_SIZE', 20),

    // Internal-only AI inference service inside Docker network (LOCAL-01..03).
    // Never point this to any external/third-party hosted AI API.
    'ai_service_url' => env('CRM_AI_SERVICE_URL', 'http://crm-ai:8090'),
    'ai_timeout_seconds' => (int) env('CRM_AI_TIMEOUT_SECONDS', 30),
    'ai_queue' => env('CRM_AI_QUEUE', 'crm-ai'),

    // G0-configurable policy placeholders (must be confirmed before locking production rules).
    'conversion_horizon_days' => (int) env('CRM_CONVERSION_HORIZON_DAYS', 60),
    'default_currency' => env('CRM_DEFAULT_CURRENCY', 'VND'),
    'default_timezone' => env('CRM_DEFAULT_TIMEZONE', 'Asia/Ho_Chi_Minh'),
];
