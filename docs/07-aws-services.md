# 07 — AWS Services (S3, SES, SQS)

## Qué es y por qué implementarlo
Tres servicios de AWS que escalan el proyecto para producción:

1. **S3** — Almacenamiento de archivos (PDFs, documentos financieros). Reemplaza el disco local.
2. **SES** — Envío de emails transaccionales (verificación, notificaciones). Reemplaza el log/mailtrap driver.
3. **SQS** — Colas de mensajes para jobs críticos (pagos). Complementa Valkey con garantías de entrega más fuertes.

## Qué cambia en el proyecto

### S3 (archivos)
| Antes | Después |
|---|---|
| `FILESYSTEM_DISK=local` | `FILESYSTEM_DISK=s3` |
| Archivos en `storage/app` | Archivos en bucket S3 |
| Perdidos si el servidor muere | Durabilidad 99.999999999% |

### SES (emails)
| Antes | Después |
|---|---|
| `MAIL_MAILER=log` | `MAIL_MAILER=ses` |
| Emails solo en logs | Emails reales entregados |

### SQS (colas críticas)
| Antes (solo Valkey) | Después (Valkey + SQS) |
|---|---|
| Todos los jobs en Valkey | Jobs de pagos en SQS |
| Si Valkey se cae, se pierden jobs | SQS garantiza entrega (at-least-once) |

## Pasos de implementación

### 1. Instalar paquetes
```bash
# S3
composer require league/flysystem-aws-s3-v3

# SES y SQS
composer require aws/aws-sdk-php
```

### 2. Variables de entorno

```env
# AWS General
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1

# S3
AWS_BUCKET=finai-documents
FILESYSTEM_DISK=s3

# SES
MAIL_MAILER=ses

# SQS
AWS_SQS_QUEUE_PAYMENTS=finai-payments-critical
AWS_SQS_QUEUE_DEFAULT=finai-default
```

### 3. Configurar S3 en `config/filesystems.php`
Laravel ya trae la configuración. Verificar:
```php
's3' => [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION'),
    'bucket' => env('AWS_BUCKET'),
],
```

Usar Storage facade en el código:
```php
use Illuminate\Support\Facades\Storage;

// Subir
Storage::disk('s3')->put("documents/{$tenantId}/{$filename}", $content);

// Descargar
$url = Storage::disk('s3')->temporaryUrl($path, now()->addMinutes(30));
```

### 4. Configurar SES en `config/mail.php`
```php
'ses' => [
    'transport' => 'ses',
],
```

**Importante**: antes de enviar emails en producción, necesitas:
1. Verificar tu dominio en AWS SES
2. Salir del sandbox de SES (solicitar a AWS)

### 5. Configurar SQS en `config/queue.php`
```php
'sqs' => [
    'driver' => 'sqs',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
    'queue' => env('AWS_SQS_QUEUE_DEFAULT', 'finai-default'),
    'suffix' => env('SQS_SUFFIX'),
    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
],
```

### 6. JobFactory — decidir Valkey vs SQS
El patrón Factory decide a qué cola va cada job:
```php
// src/Infrastructure/Queue/JobFactory.php
readonly class JobFactory
{
    public function dispatch(DomainEvent $event): void
    {
        $job = match (true) {
            $event instanceof PaymentProcessed => ProcessPaymentJob::dispatch($event)
                ->onConnection('sqs')
                ->onQueue(QueueName::PAYMENTS->value),

            default => ProcessEventJob::dispatch($event)
                ->onConnection('redis')
                ->onQueue(QueueName::DEFAULT->value),
        };
    }
}
```

### 7. Constantes de colas
```php
// app/Enums/QueueName.php
enum QueueName: string
{
    case DEFAULT = 'default';
    case PAYMENTS = 'finai-payments-critical';
}
```

**Nunca hardcodear strings de colas** — siempre usar este enum.

## Precauciones
- **S3**: en desarrollo puedes seguir usando `local` disk. Solo cambiar a `s3` en staging/producción.
- **SES**: el sandbox de SES solo permite enviar a emails verificados. Solicita salir del sandbox antes de producción.
- **SQS**: necesitas crear las colas en AWS Console o con Terraform/CloudFormation antes de usarlas.
- **Credenciales**: nunca commitear AWS keys. Usar `.env` y en producción preferir IAM roles (sin keys).
- **Costos**: S3 es barato para almacenamiento. SQS cobra por millón de requests (~$0.40). SES cobra $0.10 por 1000 emails.

## Referencias
- Laravel File Storage (S3): https://laravel.com/docs/12.x/filesystem#amazon-s3-compatible-filesystems
- Laravel Mail (SES): https://laravel.com/docs/12.x/mail#ses-driver
- Laravel Queues (SQS): https://laravel.com/docs/12.x/queues#driver-prerequisites
- AWS SDK PHP: https://github.com/aws/aws-sdk-php
- Flysystem S3: https://github.com/thephpleague/flysystem-aws-s3-v3
- AWS SES sandbox: https://docs.aws.amazon.com/ses/latest/dg/request-production-access.html
- AWS SQS pricing: https://aws.amazon.com/sqs/pricing/

## Estado actual en FinAI
El proyecto base tiene:
- `aws/aws-sdk-php` y `league/flysystem-aws-s3-v3` ya en `composer.json`
- `QueueName` enum en `app/Enums/`
- `JobFactory` en Infrastructure
- Webhooks de pago en `routes/api.php`
- `FILESYSTEM_DISK=local` y `MAIL_MAILER=log` en `.env`

Para implementar: agregar variables AWS a `.env`, cambiar `FILESYSTEM_DISK=s3`, `MAIL_MAILER=ses`, configurar SQS en `config/queue.php`, y actualizar JobFactory para decidir redis vs sqs.
