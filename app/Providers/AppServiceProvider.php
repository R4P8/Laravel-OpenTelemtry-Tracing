<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use OpenTelemetry\API\Trace\Span;
use OpenTelemetry\API\Trace\SpanKind;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
       
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
     DB::listen(function ($query) {
        $tracer = app('otel.tracer');

        if (!$tracer) {
            return;
        }

        $span = $tracer
            ->spanBuilder('db.query')
            ->setSpanKind(SpanKind::KIND_CLIENT)
            ->startSpan();

        // ✅ Standard OpenTelemetry Database Attributes
        $span->setAttribute('db.system', config('database.default'));
        $span->setAttribute('db.statement', $query->sql);
        $span->setAttribute('db.duration_ms', $query->time);

        // Bindings (jangan tampilkan pada production)
        if (env('APP_DEBUG')) {
            $span->setAttribute('db.bindings', json_encode($query->bindings));
        }

        $span->end();
    });
        
    }
}
