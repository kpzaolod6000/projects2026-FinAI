<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Repositories;

use Domain\Document\Document;
use Domain\Document\DocumentId;
use Domain\Document\DocumentRepositoryInterface;
use Domain\Document\DocumentStatus;
use Domain\Document\DocumentType;
use Domain\Document\EmbeddingVector;
use Domain\Tenant\TenantId;
use Infrastructure\Persistence\Eloquent\Models\DocumentModel;
use Pgvector\Laravel\Vector;

final readonly class EloquentDocumentRepository implements DocumentRepositoryInterface
{
    public function save(Document $document): void
    {
        $attributes = [
            'tenant_id' => $document->tenantId()->value,
            'original_name' => $document->originalName(),
            'storage_path' => $document->storagePath(),
            'type' => $document->type()->value,
            'status' => $document->status()->value,
            'text_content' => $document->textContent(),
            'uploaded_at' => $document->uploadedAt(),
        ];

        if ($document->embedding() !== null) {
            $attributes['embedding'] = new Vector($document->embedding()->toArray());
        }

        DocumentModel::query()->updateOrCreate(
            ['id' => $document->id()->value],
            $attributes,
        );
    }

    public function findById(DocumentId $id): ?Document
    {
        $model = DocumentModel::query()->find($id->value);

        return $model ? $this->toDomainEntity($model) : null;
    }

    /** @return Document[] */
    public function findByTenantId(TenantId $tenantId): array
    {
        return DocumentModel::query()
            ->where('tenant_id', $tenantId->value)
            ->orderByDesc('uploaded_at')
            ->get()
            ->map(fn (DocumentModel $model) => $this->toDomainEntity($model))
            ->all();
    }

    /** @return Document[] */
    public function searchByEmbedding(EmbeddingVector $query, TenantId $tenantId, int $limit = 5): array
    {
        $vector = new Vector($query->toArray());

        return DocumentModel::query()
            ->where('tenant_id', $tenantId->value)
            ->whereNotNull('embedding')
            ->selectRaw('*, embedding <=> ? as distance', [$vector])
            ->orderByRaw('embedding <=> ?', [$vector])
            ->limit($limit)
            ->get()
            ->map(fn (DocumentModel $model) => $this->toDomainEntity($model))
            ->all();
    }

    private function toDomainEntity(DocumentModel $model): Document
    {
        $embedding = null;
        if ($model->embedding !== null) {
            $vectorArray = $model->embedding instanceof Vector
                ? $model->embedding->toArray()
                : (array) $model->embedding;
            $embedding = new EmbeddingVector($vectorArray);
        }

        return Document::reconstitute(
            id: new DocumentId($model->id),
            tenantId: new TenantId($model->tenant_id),
            originalName: $model->original_name,
            storagePath: $model->storage_path,
            type: DocumentType::from($model->type instanceof DocumentType ? $model->type->value : $model->type),
            status: DocumentStatus::from($model->status instanceof DocumentStatus ? $model->status->value : $model->status),
            textContent: $model->text_content,
            embedding: $embedding,
            uploadedAt: $model->uploaded_at instanceof \DateTimeImmutable
                ? $model->uploaded_at
                : new \DateTimeImmutable($model->uploaded_at),
        );
    }
}
