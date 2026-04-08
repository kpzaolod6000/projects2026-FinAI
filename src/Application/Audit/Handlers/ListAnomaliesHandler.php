<?php

declare(strict_types=1);

namespace Application\Audit\Handlers;

use Application\Audit\Queries\ListAnomaliesQuery;
use Domain\Audit\AnomalyReport;
use Domain\Audit\AnomalyReportRepositoryInterface;
use Domain\Tenant\TenantId;

final readonly class ListAnomaliesHandler
{
    public function __construct(
        private AnomalyReportRepositoryInterface $anomalyReportRepository,
    ) {}

    /** @return AnomalyReport[] */
    public function handle(ListAnomaliesQuery $query): array
    {
        return $this->anomalyReportRepository->findByTenantId(new TenantId($query->tenantId));
    }
}
