# 🚀 Laravel OpenTelemetry Observability Stack
Proyek ini mengintegrasikan **Laravel 10** dengan **OpenTelemetry (OTEL)** untuk observability penuh:

- **Tracing** → dikirim ke Jaeger melalui OTEL Collector ✅
- **Metrics** → dalam pengembangan (akan dikirim ke Prometheus / Grafana) ⚙️
- **Logging** → dalam pengembangan (rencana integrasi dengan Loki) 🧩

---

## 🧩 Arsitektur Over view

![Arsitektur Overview](picture/ss.png)

## 📦 Struktur Folder Penting

``````
app/
 ├── Providers/
 │    └── OpenTelemetryServiceProvider.php   → Inisialisasi tracer + koneksi ke OTEL Collector
 │
 ├── Http/
 │    ├── Middleware/
 │    │    └── OpenTelemetryMiddleware.php   → Membuat root span per HTTP request
 │    └── Controllers/
 │         └── ProductController.php         → Manual span untuk operasi bisnis
 │
 └── Listeners/
      └── DatabaseQueryListener.php          → Tracing otomatis untuk query database

config/
 └── opentelemetry.php                       → Konfigurasi endpoint OTEL dan feature observability
``````

## ⚙️ Konfigurasi Dependensi
``composer.json``

````
{
  "require": {
    "php": "^8.1",
    "laravel/framework": "^10.0",
    "open-telemetry/api": "^1.7",
    "open-telemetry/context": "^1.4",
    "open-telemetry/exporter-otlp": "^1.3",
    "open-telemetry/gen-otlp-protobuf": "^1.8",
    "open-telemetry/opentelemetry": "^1.0",
    "open-telemetry/opentelemetry-logger-monolog": "^1.1",
    "open-telemetry/sdk": "^1.9",
    "open-telemetry/sem-conv": "^1.37",
    "open-telemetry/transport-grpc": "^1.1"
  }
}
````



## 🔧 Konfigurasi OpenTelemetry (config/opentelemetry.php)

```````````
return [
    'endpoint' => env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://otel-collector:4317'),
    'service_name' => env('OTEL_SERVICE_NAME', 'laravel-api'),
    'service_version' => env('OTEL_SERVICE_VERSION', '1.0.0'),
    'enabled' => env('OTEL_ENABLED', true),
];
```````````

###  Daftarkan OpenTelemetryServiceProvider
Edit file ```config/app.php``` di bagian providers dan tambahkan service ```provider``` baru:

``````
'providers' => [
    /*
    |--------------------------------------------------------------------------
    | Application Service Providers
    |--------------------------------------------------------------------------
    */
    App\Providers\OpenTelemetryServiceProvider::class,
],
``````

###  Buat File app/Providers/OpenTelemetryServiceProvider.php

File ini bertugas menginisialisasi **TracerProvider**, mengatur **OTLP exporter**, dan menyiapkan **middleware** otomatis untuk tracing request Laravel.

Contoh implementasi:
``````
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Keepsuit\LaravelOpenTelemetry\Facades\Tracer;
use OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Trace\TracerProvider;
use OpenTelemetry\SDK\Trace\SimpleSpanProcessor;

class OpenTelemetryServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        $endpoint = config('opentelemetry.exporter.endpoint');
        $serviceName = config('opentelemetry.service.name');

        $transport = (new OtlpHttpTransportFactory())->create($endpoint);
        $exporter = new SpanExporter($transport);

        $tracerProvider = new TracerProvider(
            new SimpleSpanProcessor($exporter)
        );

        Tracer::setTracerProvider($tracerProvider, $serviceName);
    }
}
``````

### ambahkan Middleware untuk HTTP Request Tracing

Tambahkan middleware di ``app/Http/Kernel.php`` agar setiap HTTP request otomatis ditracing:

``````
protected $middleware = [
    \App\Http\Middleware\OpenTelemetryMiddleware::class,
];
```````
Middleware ini akan membuat span baru untuk setiap request dan otomatis mencatat durasi serta error.

### Jalankan OTEL Collector dan Jaeger

Pastikan kamu sudah menjalankan OTEL Collector dan Jaeger, misalnya lewat ```docker-compose.yml```:

````````
otel-collector:
  image: otel/opentelemetry-collector:latest
  command: ["--config=/etc/otel/config.yaml"]
  volumes:
    - ./otel-config.yaml:/etc/otel/config.yaml
  ports:
    - "4317:4317"
    - "4318:4318"

jaeger:
  image: jaegertracing/all-in-one:latest
  ports:
    - "16686:16686"
````````
Setelah semua langkah di atas:

- Setiap request Laravel akan menghasilkan span.
- Spans dikirim via gRPC ke **OTEL Collector ``(:4317)``**.
- Dari collector diteruskan ke Jaeger, lalu kamu dapat melihat trace



## 🧠 Komponen Penting

**🧩 1. OpenTelemetryServiceProvider**

- Mendaftarkan **TracerProvider** dan menghubungkannya ke OTEL Collector melalui gRPC.
- Didaftarkan otomatis di ``config/app.php`` → ``providers[]``.

Contoh log sukses:
`````
[2025-11-06 04:27:41] production.INFO: ✅ OpenTelemetry gRPC connected → http://otel-collector:4317
``````

**🧩 2. OpenTelemetryMiddleware**

- Membuat **root span** untuk setiap HTTP request.
- Mengatur context propagation untuk child span (controller & DB).

`````````
GET /api/products
└── ProductController.index
     └── db.query
``````````

**🧩 3. DatabaseQueryListener** 

- Mencatat span tracing otomatis untuk setiap query SQL yang dieksekusi Laravel.
- Mengandung atribut seperti:
  
  - ```db.statement```
  - ```db.time```
  - ```db.system```

**🧩 4. Manual Controller Tracing** 

- Menambahkan span secara manual pada logika bisnis penting. 

Contoh:

````
$span = Globals::tracerProvider()->getTracer('laravel-controller')
    ->spanBuilder('ProductController.store')
    ->startSpan();

$span->setAttribute('product.created', true);
$span->end();
````
## 🧱 Jalur Data Tracing 

**1.** Laravel menghasilkan span (middleware, controller, DB listener)
**2.** Spans dikirim ke **OTEL Collector** via gRPC
**3.**  OTEL Collector meneruskan ke **Jaeger**
**4.** Jaeger menampilkan trace tree dan dependency graph

### 📸 Tampilan Hasil di Jaeger UI

Gambar di bawah ini menunjukkan hasil tracing dari `ProductController.index` pada aplikasi Laravel:


![Tracing View](picture/tracingview2.png)


**🧠 Detail Span dan Query Database**
Pada tampilan detail trace:

- Span utama ``ProductController.index`` merepresentasikan eksekusi fungsi controller.
- Span anak ``db.query`` menunjukkan aktivitas query database yang dilakukan selama request berlangsung.
- dapat melihat atribut seperti:
   
   - ``db.system = pgsql``
   - ``db.statement = select * from "products"``
   - ``db.duration_ms`` menunjukkan durasi query.

![Tracing View](picture/tracingview.png)



## 🧰 Setup Docker Compose (Contoh)

``````````
services:
  laravel:
    build: .
    environment:
      - OTEL_EXPORTER_OTLP_ENDPOINT=http://otel-collector:4317
      - OTEL_SERVICE_NAME=laravel-api
    depends_on:
      - otel-collector

  otel-collector:
    image: otel/opentelemetry-collector:latest
    command: ["--config=/etc/otel-collector-config.yaml"]
    volumes:
      - ./otel-collector-config.yaml:/etc/otel-collector-config.yaml
    ports:
      - "4317:4317"
      - "4318:4318"

  jaeger:
    image: jaegertracing/all-in-one:latest
    ports:
      - "16686:16686"
``````````

### 📊 Hasil di Jaeger UI

Contoh trace:

``````
Service: laravel-api
Span Tree:
 ├── GET /api/products
 │    ├── ProductController.index
 │    │    └── db.query (SELECT * FROM products)
 │    └── ProductController.show
 │         └── db.query (SELECT * FROM products WHERE id = ?)
``````

###  ✅ Kesimpulan

| Komponen                       | Fungsi                                            | Level       |
| ------------------------------ | ------------------------------------------------- | ----------- |
| `OpenTelemetryServiceProvider` | Inisialisasi tracer dan koneksi ke OTEL Collector | Global      |
| `OpenTelemetryMiddleware`      | Membuat root span untuk tiap HTTP request         | HTTP Layer  |
| `DatabaseQueryListener`        | Span otomatis untuk query database                | DB Layer    |
| Manual Span di Controller      | Tracing logika bisnis spesifik                    | App Layer   |
| `config/opentelemetry.php`     | Sumber konfigurasi endpoint dan metadata          | Konfigurasi |

