<?php

declare(strict_types=1);

namespace Domain\Audit\Events;

use Domain\Audit\AnomalyReportId;
use Domain\Audit\AnomalyType;
use Domain\Document\DocumentId;
use Domain\Shared\DomainEvent;
use Domain\Tenant\TenantId;

final readonly class AnomalyFound extends DomainEvent
{
    public function __construct(
        public AnomalyReportId $anomalyReportId,
        public TenantId $tenantId,
        public DocumentId $documentId,
        public AnomalyType $anomalyType,
    ) {
        parent::__construct();
    }
}
