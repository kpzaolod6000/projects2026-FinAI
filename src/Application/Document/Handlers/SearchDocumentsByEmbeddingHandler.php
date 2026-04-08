<?php

declare(strict_types=1);

namespace Application\Document\Handlers;

use Application\Document\Queries\SearchDocumentsByEmbeddingQuery;
use Application\Ports\EmbeddingPort;
use Domain\Document\Document;
use Domain\Document\DocumentRepositoryInterface;
use Domain\Document\EmbeddingVector;
use Domain\Tenant\TenantId;

final readonly class SearchDocumentsByEmbeddingHandler
{
    public function __construct(
        private DocumentRepositoryInterface $documentRepository,
        private EmbeddingPort $embeddingPort,
    ) {}

    /** @return Document[] */
    public function handle(SearchDocumentsByEmbeddingQuery $query): array
    {
        $values = $this->embeddingPort->embed($query->queryText);
        $queryVector = new EmbeddingVector($values);

        return $this->documentRepository->searchByEmbedding(
            query: $queryVector,
            tenantId: new TenantId($query->tenantId),
            limit: $query->limit,
        );
    }
}
