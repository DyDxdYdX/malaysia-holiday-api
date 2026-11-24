<?php

return [
    'enabled' => env('ANALYTICS_ENABLED', true),

    'audit_log_retention_days' => (int) env('AUDIT_LOG_RETENTION_DAYS', 365),

    'audit_log_pruning_enabled' => env('AUDIT_LOG_PRUNING_ENABLED', false),
];
