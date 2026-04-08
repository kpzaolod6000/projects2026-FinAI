<?php

declare(strict_types=1);

namespace Domain\Audit;

use Domain\Document\DocumentId;
use Domain\Tenant\TenantId;

interface AnomalyReportRepositoryInterface
{
    public function save(AnomalyReport $report): void;

    /** @return AnomalyReport[] */
    public function findByTenantId(TenantId $tenantId): array;

    /** @return AnomalyReport[] */
    public function findByDocumentId(DocumentId $documentId): array;
}
