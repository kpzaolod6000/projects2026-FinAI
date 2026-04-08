<?php

declare(strict_types=1);

namespace Domain\Document\Events;

use Domain\Document\DocumentId;
use Domain\Shared\DomainEvent;
use Domain\Tenant\TenantId;

final readonly class DocumentProcessed extends DomainEvent
{
    public function __construct(
        public DocumentId $documentId,
        public TenantId $tenantId,
    ) {
        parent::__construct();
    }
}
