<?php

declare(strict_types=1);

use Domain\Document\Document;
use Domain\Document\DocumentId;
use Domain\Document\DocumentStatus;
use Domain\Document\DocumentType;
use Domain\Document\EmbeddingVector;
use Domain\Document\Events\DocumentProcessed;
use Domain\Document\Events\DocumentUploaded;
use Domain\Tenant\TenantId;

it('records DocumentUploaded event on creation', function () {
    $document = Document::upload(
        id: new DocumentId('550e8400-e29b-41d4-a716-446655440000'),
        tenantId: new TenantId('660e8400-e29b-41d4-a716-446655440000'),
        originalName: 'test.pdf',
        storagePath: 'documents/test.pdf',
        type: DocumentType::PDF,
    );

    $events = $document->pullDomainEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(DocumentUploaded::class)
        ->and($document->status())->toBe(DocumentStatus::Pending);
});

it('changes status and records event on markAsProcessed', function () {
    $document = Document::upload(
        id: new DocumentId('550e8400-e29b-41d4-a716-446655440000'),
        tenantId: new TenantId('660e8400-e29b-41d4-a716-446655440000'),
        originalName: 'test.pdf',
        storagePath: 'documents/test.pdf',
        type: DocumentType::PDF,
    );

    $document->pullDomainEvents(); // clear creation event

    $document->markAsProcessed('Extracted text content');

    expect($document->status())->toBe(DocumentStatus::Processed)
        ->and($document->textContent())->toBe('Extracted text content');

    $events = $document->pullDomainEvents();
    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(DocumentProcessed::class);
});

it('attaches embedding to document', function () {
    $document = Document::upload(
        id: new DocumentId('550e8400-e29b-41d4-a716-446655440000'),
        tenantId: new TenantId('660e8400-e29b-41d4-a716-446655440000'),
        originalName: 'test.pdf',
        storagePath: 'documents/test.pdf',
        type: DocumentType::PDF,
    );

    expect($document->embedding())->toBeNull();

    $embedding = new EmbeddingVector(array_fill(0, 1536, 0.5));
    $document->attachEmbedding($embedding);

    expect($document->embedding())->not->toBeNull()
        ->and($document->embedding()->dimensions)->toBe(1536);
});
