<?php

declare(strict_types=1);

namespace Domain\Document;

use Domain\Document\Events\DocumentProcessed;
use Domain\Document\Events\DocumentUploaded;
use Domain\Shared\Entity;
use Domain\Shared\UuidValueObject;
use Domain\Tenant\TenantId;

final class Document extends Entity
{
    private function __construct(
        private readonly DocumentId $documentId,
        private readonly TenantId $tenantId,
        private readonly string $originalName,
        private readonly string $storagePath,
        private readonly DocumentType $type,
        private DocumentStatus $status,
        private ?string $textContent,
        private ?EmbeddingVector $embedding,
        private readonly \DateTimeImmutable $uploadedAt,
    ) {}

    public static function upload(
        DocumentId $id,
        TenantId $tenantId,
        string $originalName,
        string $storagePath,
        DocumentType $type,
    ): self {
        $document = new self(
            documentId: $id,
            tenantId: $tenantId,
            originalName: $originalName,
            storagePath: $storagePath,
            type: $type,
            status: DocumentStatus::Pending,
            textContent: null,
            embedding: null,
            uploadedAt: new \DateTimeImmutable,
        );

        $document->recordEvent(new DocumentUploaded($id, $tenantId));

        return $document;
    }

    public static function reconstitute(
        DocumentId $id,
        TenantId $tenantId,
        string $originalName,
        string $storagePath,
        DocumentType $type,
        DocumentStatus $status,
        ?string $textContent,
        ?EmbeddingVector $embedding,
        \DateTimeImmutable $uploadedAt,
    ): self {
        return new self($id, $tenantId, $originalName, $storagePath, $type, $status, $textContent, $embedding, $uploadedAt);
    }

    public function markAsProcessed(string $textContent): void
    {
        $this->status = DocumentStatus::Processed;
        $this->textContent = $textContent;
        $this->recordEvent(new DocumentProcessed($this->documentId, $this->tenantId));
    }

    public function markAsFailed(): void
    {
        $this->status = DocumentStatus::Failed;
    }

    public function attachEmbedding(EmbeddingVector $embedding): void
    {
        $this->embedding = $embedding;
    }

    public function id(): UuidValueObject
    {
        return $this->documentId;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function originalName(): string
    {
        return $this->originalName;
    }

    public function storagePath(): string
    {
        return $this->storagePath;
    }

    public function type(): DocumentType
    {
        return $this->type;
    }

    public function status(): DocumentStatus
    {
        return $this->status;
    }

    public function textContent(): ?string
    {
        return $this->textContent;
    }

    public function embedding(): ?EmbeddingVector
    {
        return $this->embedding;
    }

    public function uploadedAt(): \DateTimeImmutable
    {
        return $this->uploadedAt;
    }
}
