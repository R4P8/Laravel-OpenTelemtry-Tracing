<?php

namespace App\Listeners;

use Illuminate\Database\Events\QueryExecuted;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;

class DatabaseQueryListener
{
    public function handle(QueryExecuted $event): void
    {
        // Ambil tracer global
        $tracer = Globals::tracerProvider()->getTracer('laravel-database');

        // Buat span baru untuk setiap query
        $span = $tracer
            ->spanBuilder('DB Query')
            ->setSpanKind(SpanKind::KIND_CLIENT)
            ->startSpan();

        try {
            $sql = $event->sql;
            $bindings = json_encode($event->bindings);
            $time = $event->time;

            $span->setAttribute('db.system', $event->connection->getDriverName());
            $span->setAttribute('db.name', $event->connection->getDatabaseName());
            $span->setAttribute('db.statement', $sql);
            $span->setAttribute('db.bindings', $bindings);
            $span->setAttribute('db.duration_ms', $time);
        } catch (\Throwable $e) {
            $span->setStatus(StatusCode::ERROR, $e->getMessage());
        } finally {
            $span->end();
        }
    }
}
