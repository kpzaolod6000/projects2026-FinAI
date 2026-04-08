<?php

declare(strict_types=1);

namespace Application\Document\Handlers;

use Application\Document\Queries\ListDocumentsQuery;
use Domain\Document\Document;
use Domain\Document\DocumentRepositoryInterface;
use Domain\Tenant\TenantId;

final readonly class ListDocumentsHandler
{
    public function __construct(
        private DocumentRepositoryInterface $documentRepository,
    ) {}

    /** @return Document[] */
    public function handle(ListDocumentsQuery $query): array
    {
        return $this->documentRepository->findByTenantId(new TenantId($query->tenantId));
    }
}
