<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\InMemory;

use Domain\Audit\AnomalyReport;
use Domain\Audit\AnomalyReportRepositoryInterface;
use Domain\Document\DocumentId;
use Domain\Tenant\TenantId;

final class InMemoryAnomalyReportRepository implements AnomalyReportRepositoryInterface
{
    /** @var array<string, AnomalyReport> */
    private array $reports = [];

    public function save(AnomalyReport $report): void
    {
        $this->reports[$report->id()->value] = $report;
    }

    /** @return AnomalyReport[] */
    public function findByTenantId(TenantId $tenantId): array
    {
        return array_values(array_filter(
            $this->reports,
            fn (AnomalyReport $r) => $r->tenantId()->equals($tenantId),
        ));
    }

    /** @return AnomalyReport[] */
    public function findByDocumentId(DocumentId $documentId): array
    {
        return array_values(array_filter(
            $this->reports,
            fn (AnomalyReport $r) => $r->documentId()->equals($documentId),
        ));
    }
}
