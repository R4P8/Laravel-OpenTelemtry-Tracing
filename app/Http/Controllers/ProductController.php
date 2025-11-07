<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\Span;
use OpenTelemetry\Context\Context;

class ProductController extends Controller
{

    protected function startSpan(string $name) : array
    {
        $tracer = app('otel.tracer'); 

        $span = $tracer->spanBuilder($name)
            ->setParent(Context::getCurrent())
            ->startSpan();

        $scope = $span->activate();

        return [$span, $scope];
    }

    
    public function index(): JsonResponse
    {
        [$span, $scope] = $this->startSpan('ProductController.index');
        try {
            $products = Product::all();
            $span->setAttribute('product.count', $products->count());

            return response()->json($products);
        } catch (\Throwable $e) {
            $span->recordException($e);
            $span->setStatus(\OpenTelemetry\API\Trace\StatusCode::STATUS_ERROR, $e->getMessage());
            throw $e;
        } finally {
            $scope->detach();
            $span->end();
        }
    }

   
    public function store(Request $request): JsonResponse
    {
       [$span, $scope] = $this->startSpan('ProductController.store');

        try {
            $validated = $request->validate([
                'name'     => 'required|string|max:255',
                'price'    => 'required|numeric|min:0',
                'category' => 'nullable|string|max:255',
                'stock'    => 'required|integer|min:0',
            ]);

            $product = Product::create($validated);

            $span->setAttribute('product.name', $product->name);
            $span->setAttribute('product.price', $product->price);
            $span->setAttribute('product.id', $product->id);
            $span->setAttribute('product.category', $product->category);
            $span->setAttribute('product.stock', $product->stock);

            return response()->json([
                'message' => 'Product created successfully',
                'data'    => $product,
            ], 201);
        } catch (\Throwable $e) {
            $span->recordException($e);
            $span->setStatus(\OpenTelemetry\API\Trace\StatusCode::STATUS_ERROR, $e->getMessage());
            throw $e;
        } finally {
            $scope->detach();
            $span->end();
        }
    }

    
    public function show(Product $product): JsonResponse
    {
        [$span, $scope] = $this->startSpan('ProductController.show');

        try {
            $span->setAttribute('product.id', $product->id);
            return response()->json($product);
        } catch (\Throwable $e) {
            $span->recordException($e);
            $span->setStatus(\OpenTelemetry\API\Trace\StatusCode::STATUS_ERROR, $e->getMessage());
            throw $e;
        } finally {
            $scope->detach();
            $span->end();
        }
    }

    
    public function update(Request $request, Product $product): JsonResponse
    {
        [$span, $scope] = $this->startSpan('ProductController.update');

        try {
            $validated = $request->validate([
                'name'     => 'sometimes|required|string|max:255',
                'price'    => 'sometimes|required|numeric|min:0',
                'category' => 'sometimes|nullable|string|max:255',
                'stock'    => 'sometimes|required|integer|min:0',
            ]);

            $product->update($validated);

            $span->setAttribute('product.id', $product->id);
            $span->setAttribute('updated.fields', implode(',', array_keys($validated)));

            return response()->json([
                'message' => 'Product updated successfully',
                'data'    => $product,
            ]);
        } catch (\Throwable $e) {
            $span->recordException($e);
            $span->setStatus(\OpenTelemetry\API\Trace\StatusCode::STATUS_ERROR, $e->getMessage());
            throw $e;
        } finally {
            $scope->detach();
            $span->end();
        }
    }

    
    public function destroy(Product $product): JsonResponse
    {
        [$span, $scope] = $this->startSpan('ProductController.destroy');

        try {
            $product->delete();
            $span->setAttribute('product.id', $product->id);

            return response()->json([
                'message' => 'Product deleted successfully',
            ]);
        } catch (\Throwable $e) {
            $span->recordException($e);
            $span->setStatus(\OpenTelemetry\API\Trace\StatusCode::STATUS_ERROR, $e->getMessage());
            throw $e;
        } finally {
            $scope->detach();
            $span->end();
        }
    }
}
