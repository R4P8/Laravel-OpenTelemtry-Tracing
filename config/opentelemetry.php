<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OpenTelemetry Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration file defines the OpenTelemetry settings for tracing
    | and exporting spans to the OTLP Collector using gRPC.
    |
    */

    'service_name' => env('OTEL_SERVICE_NAME', 'laravel-api'),

    'exporter' => [
        // OTLP gRPC endpoint (without scheme)
        'endpoint' => env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://otel-collector:4317'),
        // Protocol used for OTLP export (grpc or http)
        'protocol' => env('OTEL_EXPORTER_OTLP_PROTOCOL', 'grpc'),
        // Whether to use insecure connection (for Docker internal communication)
        'insecure' => env('OTEL_EXPORTER_OTLP_INSECURE', true),
    ],

    'processor' => [
        // Type of span processor: batch or simple
        'type' => env('OTEL_SPAN_PROCESSOR', 'batch'),
        // Batch span processor options (only used for batch type)
        'batch' => [
            'schedule_delay' => env('OTEL_BATCH_SCHEDULE_DELAY', 5000),
            'max_queue_size' => env('OTEL_BATCH_MAX_QUEUE_SIZE', 2048),
            'max_export_batch_size' => env('OTEL_BATCH_MAX_EXPORT_BATCH_SIZE', 512),
        ],
    ],

    'logging' => [
        'enabled' => env('OTEL_LOGGING_ENABLED', true),
        'level' => env('OTEL_LOG_LEVEL', 'debug'),
    ],

    'resource' => [
        'attributes' => [
            'service.name' => env('OTEL_SERVICE_NAME', 'laravel-api'),
            'service.version' => env('APP_VERSION', '1.0.0'),
            'deployment.environment' => env('APP_ENV', 'production'),
        ],
    ],
];
