<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Log;

use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Signals;
use OpenTelemetry\Contrib\Grpc\GrpcTransportFactory;
use OpenTelemetry\Contrib\Otlp\OtlpUtil;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Trace\TracerProvider;
use OpenTelemetry\SDK\Trace\SpanProcessor\BatchSpanProcessor;
use OpenTelemetry\SDK\Common\Time\ClockFactory;
use OpenTelemetry\SDK\Resource\ResourceInfoFactory;
use OpenTelemetry\SDK\Resource\ResourceInfo;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SemConv\ResourceAttributes;

class OpenTelemetryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('otel.tracer', function () {

            //  endpoint untuk gRPC 
            $endpoint = env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://otel-collector:4317');
            $serviceName = env('OTEL_SERVICE_NAME', 'laravel-api');

            try {
                //  Transport gRPC (gunakan factory bawaan)
                $transport = (new GrpcTransportFactory())->create(
                    $endpoint . OtlpUtil::method(Signals::TRACE),
                    'application/x-protobuf'
                );

                //  Exporter OTLP gRPC
                $exporter = new SpanExporter($transport);

                $clock = ClockFactory::getDefault();

                //  Buat span processor dengan Clock default
                $processor = new BatchSpanProcessor($exporter, $clock);


                //  Resource metadata
                $resource = ResourceInfo::create(
                    Attributes::create([
                        ResourceAttributes::SERVICE_NAME => $serviceName,
                        ResourceAttributes::SERVICE_VERSION => env('OTEL_SERVICE_VERSION', '1.0.0'),
                        'deployment.environment' => env('APP_ENV', 'production'),
                        ResourceAttributes::TELEMETRY_SDK_LANGUAGE => 'php',
                        ResourceAttributes::TELEMETRY_SDK_NAME => 'opentelemetry',
                    ])
                );

                //  Tracer provider
                $provider = new TracerProvider(
                    [$processor],
                    null, // array of processors 
                    $resource
                );

                Globals::registerInitializer(function (string $signal) use ($provider) {
                    if ($signal === Signals::TRACE) {
                        return $provider;
                    }
                    return null;
                });
                app()->instance('otel.tracerProvider', $provider);

                Log::info("✅ OpenTelemetry gRPC connected → {$endpoint}");

                return $provider->getTracer($serviceName);

            } catch (\Throwable $e) {
                Log::error("❌ OTEL FAILED: " . $e->getMessage(), [
                    'endpoint' => $endpoint,
                    'service' => $serviceName,
                ]);

                return Globals::tracerProvider()->getTracer('noop');
            }
        });
    }

    public function boot(): void
    {
        $this->app->terminating(function () {
            if (app()->bound('otel.tracerProvider')) {
                app('otel.tracerProvider')->shutdown();
            }
        });
    }
}
