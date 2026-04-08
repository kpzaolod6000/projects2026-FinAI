<?php

declare(strict_types=1);

use Application\Audit\Commands\AskAuditorCommand;
use Application\Audit\Handlers\AskAuditorHandler;
use Application\Ports\AuditAgentPort;
use Domain\Document\Document;
use Domain\Document\DocumentId;
use Domain\Document\DocumentType;
use Domain\Document\EmbeddingVector;
use Domain\Tenant\TenantId;
use Infrastructure\AI\FakeEmbeddingAdapter;
use Infrastructure\Persistence\InMemory\InMemoryDocumentRepository;

it('executes the full RAG pipeline', function () {
    $repository = new InMemoryDocumentRepository;
    $embeddingPort = new FakeEmbeddingAdapter;

    $fakeAgent = new class implements AuditAgentPort
    {
        public function ask(string $question, array $context): Generator
        {
            yield 'Based on the documents, ';
            yield 'no anomalies were found.';
        }
    };

    $handler = new AskAuditorHandler($repository, $embeddingPort, $fakeAgent);

    // Set up a document with embedding
    $document = Document::upload(
        id: new DocumentId('550e8400-e29b-41d4-a716-446655440000'),
        tenantId: new TenantId('660e8400-e29b-41d4-a716-446655440000'),
        originalName: 'test.pdf',
        storagePath: 'documents/test.pdf',
        type: DocumentType::PDF,
    );
    $document->markAsProcessed('Invoice #123 for $5,000 from Acme Corp.');
    $document->attachEmbedding(new EmbeddingVector(array_fill(0, 1536, 0.0)));
    $repository->save($document);

    $command = new AskAuditorCommand(
        tenantId: '660e8400-e29b-41d4-a716-446655440000',
        question: 'Are there any anomalies?',
    );

    $generator = $handler->handle($command);
    $result = '';
    foreach ($generator as $chunk) {
        $result .= $chunk;
    }

    expect($result)->toBe('Based on the documents, no anomalies were found.');
});
