<?php

declare(strict_types=1);

use Application\Document\Commands\GenerateEmbeddingCommand;
use Application\Document\Handlers\GenerateEmbeddingHandler;
use Domain\Document\Document;
use Domain\Document\DocumentId;
use Domain\Document\DocumentType;
use Domain\Tenant\TenantId;
use Infrastructure\AI\FakeEmbeddingAdapter;
use Infrastructure\Persistence\InMemory\InMemoryDocumentRepository;

it('generates and attaches an embedding to a document', function () {
    $repository = new InMemoryDocumentRepository;
    $embeddingPort = new FakeEmbeddingAdapter;
    $handler = new GenerateEmbeddingHandler($repository, $embeddingPort);

    $document = Document::upload(
        id: new DocumentId('550e8400-e29b-41d4-a716-446655440000'),
        tenantId: new TenantId('660e8400-e29b-41d4-a716-446655440000'),
        originalName: 'test.pdf',
        storagePath: 'documents/test.pdf',
        type: DocumentType::PDF,
    );
    $document->markAsProcessed('This is the extracted text content of the document.');
    $repository->save($document);

    $handler->handle(new GenerateEmbeddingCommand('550e8400-e29b-41d4-a716-446655440000'));

    $updated = $repository->findById(new DocumentId('550e8400-e29b-41d4-a716-446655440000'));
    expect($updated->embedding())->not->toBeNull()
        ->and($updated->embedding()->dimensions)->toBe(1536);
});

it('throws when document has no text content', function () {
    $repository = new InMemoryDocumentRepository;
    $embeddingPort = new FakeEmbeddingAdapter;
    $handler = new GenerateEmbeddingHandler($repository, $embeddingPort);

    $document = Document::upload(
        id: new DocumentId('550e8400-e29b-41d4-a716-446655440000'),
        tenantId: new TenantId('660e8400-e29b-41d4-a716-446655440000'),
        originalName: 'test.pdf',
        storagePath: 'documents/test.pdf',
        type: DocumentType::PDF,
    );
    $repository->save($document);

    $handler->handle(new GenerateEmbeddingCommand('550e8400-e29b-41d4-a716-446655440000'));
})->throws(LogicException::class, 'Document has no text content to embed');
