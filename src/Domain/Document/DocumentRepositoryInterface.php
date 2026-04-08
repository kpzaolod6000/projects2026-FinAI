<?php

declare(strict_types=1);

namespace Domain\Document;

use Domain\Tenant\TenantId;

interface DocumentRepositoryInterface
{
    public function save(Document $document): void;

    public function findById(DocumentId $id): ?Document;

    /** @return Document[] */
    public function findByTenantId(TenantId $tenantId): array;

    /**
     * Semantic search using vector similarity (pgvector).
     *
     * @return Document[]
     */
    public function searchByEmbedding(EmbeddingVector $query, TenantId $tenantId, int $limit = 5): array;
}
