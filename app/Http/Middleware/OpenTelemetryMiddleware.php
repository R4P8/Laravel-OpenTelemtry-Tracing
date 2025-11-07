<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\Propagation\TraceContextPropagator;
use OpenTelemetry\Context\Propagation\ArrayAccessGetterSetter;
use OpenTelemetry\Context\Context;

class OpenTelemetryMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $propagator = TraceContextPropagator::getInstance();
        $carrier = $request->headers->all();
        $getterSetter = new ArrayAccessGetterSetter();
        $parentContext = $propagator->extract($carrier, $getterSetter);

        $tracer = Globals::tracerProvider()->getTracer('laravel-api');

        $span = $tracer->spanBuilder($request->method() . ' ' . $request->path())
            ->setParent($parentContext)
            ->setSpanKind(SpanKind::KIND_SERVER)
            ->startSpan();

        $scope = $span->activate();

        try {
            $response = $next($request);

            $span->setAttribute('http.status_code', $response->getStatusCode());

            return $response;
        } catch (\Throwable $e) {
            $span->recordException($e);
            $span->setStatus(StatusCode::STATUS_ERROR, $e->getMessage());
            throw $e;
        } finally {
            $scope->detach();
            $span->end();
        }
    }

}
