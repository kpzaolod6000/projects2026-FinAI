<?php

declare(strict_types=1);

use Application\Document\Commands\IngestDocumentCommand;
use Application\Document\Handlers\IngestDocumentHandler;
use Domain\Document\DocumentStatus;
use Domain\Document\DocumentType;
use Infrastructure\Persistence\InMemory\InMemoryDocumentRepository;

it('ingests a document and saves it to the repository', function () {
    $repository = new InMemoryDocumentRepository;
    $handler = new IngestDocumentHandler($repository);

    $command = new IngestDocumentCommand(
        tenantId: '550e8400-e29b-41d4-a716-446655440000',
        originalName: 'invoice.pdf',
        storagePath: 'documents/invoice.pdf',
        type: 'pdf',
    );

    $document = $handler->handle($command);

    expect($document->originalName())->toBe('invoice.pdf')
        ->and($document->type())->toBe(DocumentType::PDF)
        ->and($document->status())->toBe(DocumentStatus::Pending);

    $found = $repository->findById($document->id());
    expect($found)->not->toBeNull();
});
