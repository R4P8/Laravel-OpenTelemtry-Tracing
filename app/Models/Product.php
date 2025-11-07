<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\Context\Context;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'category',
        'stock',
    ];

    // Casts untuk memastikan tipe data saat serialisasi
    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
    ];

    protected static function booted(): void
    {
        static::created(function ($product) {
            self::traceSpan('Product.create', [
                'product.id' => $product->id,
                'product.name' => $product->name,
                'product.price' => $product->price,
                'product.category' => $product->category,
                'product.stock' => $product->stock,
            ]);
        });

        static::updated(function ($product) {
            self::traceSpan('Product.update', [
                'product.id' => $product->id,
                'product.name' => $product->name,
                'product.price' => $product->price,
                'product.category' => $product->category,
                'product.stock' => $product->stock,
            ]);
        });

        static::deleted(function ($product) {
            self::traceSpan('Product.delete', [
                'product.id' => $product->id,
                'product.name' => $product->name,
            ]);
        });
    }

    protected static function traceSpan(string $operation, array $attributes = []): void
    {
        try {
            $tracer = app('otel.tracer');

            $span = $tracer->spanBuilder($operation)
                ->setParent(Context::getCurrent())
                ->setSpanKind(SpanKind::KIND_INTERNAL)
                ->startSpan();

            $scope = $span->activate();

            foreach ($attributes as $key => $value) {
                $span->setAttribute($key, (string) $value);
            }

            $scope->detach();
            $span->end();
        } catch (\Throwable $e) {
            // Hindari error menghentikan request utama
            \Log::error('OpenTelemetry tracing failed: ' . $e->getMessage());
        }
    }
}
