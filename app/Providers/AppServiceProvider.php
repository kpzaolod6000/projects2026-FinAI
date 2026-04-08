<?php

declare(strict_types=1);

namespace App\Providers;

use Application\Ports\AuditAgentPort;
use Application\Ports\EmbeddingPort;
use Domain\Audit\AnomalyReportRepositoryInterface;
use Domain\Document\DocumentRepositoryInterface;
use Domain\Payment\PaymentRepositoryInterface;
use Domain\Tenant\TenantRepositoryInterface;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Infrastructure\AI\OpenAIAuditAgentAdapter;
use Infrastructure\AI\OpenAIEmbeddingAdapter;
use Infrastructure\Persistence\Eloquent\Repositories\EloquentAnomalyReportRepository;
use Infrastructure\Persistence\Eloquent\Repositories\EloquentDocumentRepository;
use Infrastructure\Persistence\Eloquent\Repositories\EloquentPaymentRepository;
use Infrastructure\Persistence\Eloquent\Repositories\EloquentTenantRepository;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repository bindings
        $this->app->bind(DocumentRepositoryInterface::class, EloquentDocumentRepository::class);
        $this->app->bind(TenantRepositoryInterface::class, EloquentTenantRepository::class);
        $this->app->bind(PaymentRepositoryInterface::class, EloquentPaymentRepository::class);
        $this->app->bind(AnomalyReportRepositoryInterface::class, EloquentAnomalyReportRepository::class);

        // AI port bindings
        $this->app->bind(EmbeddingPort::class, OpenAIEmbeddingAdapter::class);
        $this->app->bind(AuditAgentPort::class, OpenAIAuditAgentAdapter::class);
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
    }
}
