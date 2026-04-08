<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\InMemory;

use Domain\Document\Document;
use Domain\Document\DocumentId;
use Domain\Document\DocumentRepositoryInterface;
use Domain\Document\EmbeddingVector;
use Domain\Tenant\TenantId;

final class InMemoryDocumentRepository implements DocumentRepositoryInterface
{
    /** @var array<string, Document> */
    private array $documents = [];

    public function save(Document $document): void
    {
        $this->documents[$document->id()->value] = $document;
    }

    public function findById(DocumentId $id): ?Document
    {
        return $this->documents[$id->value] ?? null;
    }

    /** @return Document[] */
    public function findByTenantId(TenantId $tenantId): array
    {
        return array_values(array_filter(
            $this->documents,
            fn (Document $doc) => $doc->tenantId()->equals($tenantId),
        ));
    }

    /** @return Document[] */
    public function searchByEmbedding(EmbeddingVector $query, TenantId $tenantId, int $limit = 5): array
    {
        $filtered = array_filter(
            $this->documents,
            fn (Document $doc) => $doc->tenantId()->equals($tenantId) && $doc->embedding() !== null,
        );

        return array_slice(array_values($filtered), 0, $limit);
    }
}
