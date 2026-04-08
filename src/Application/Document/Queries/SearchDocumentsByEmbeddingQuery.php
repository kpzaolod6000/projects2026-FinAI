<?php

declare(strict_types=1);

namespace Application\Document\Queries;

final readonly class SearchDocumentsByEmbeddingQuery
{
    public function __construct(
        public string $tenantId,
        public string $queryText,
        public int $limit = 5,
    ) {}
}
