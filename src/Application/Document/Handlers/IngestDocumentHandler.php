<?php

declare(strict_types=1);

namespace Application\Document\Handlers;

use Application\Document\Commands\IngestDocumentCommand;
use Domain\Document\Document;
use Domain\Document\DocumentId;
use Domain\Document\DocumentRepositoryInterface;
use Domain\Document\DocumentType;
use Domain\Tenant\TenantId;
use Illuminate\Support\Str;

final readonly class IngestDocumentHandler
{
    public function __construct(
        private DocumentRepositoryInterface $documentRepository,
    ) {}

    public function handle(IngestDocumentCommand $command): Document
    {
        $document = Document::upload(
            id: new DocumentId(Str::uuid()->toString()),
            tenantId: new TenantId($command->tenantId),
            originalName: $command->originalName,
            storagePath: $command->storagePath,
            type: DocumentType::from($command->type),
        );

        $this->documentRepository->save($document);

        return $document;
    }
}
