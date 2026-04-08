<?php

declare(strict_types=1);

namespace Application\Document\Handlers;

use Application\Document\Commands\GenerateEmbeddingCommand;
use Application\Ports\EmbeddingPort;
use Domain\Document\DocumentId;
use Domain\Document\DocumentRepositoryInterface;
use Domain\Document\EmbeddingVector;

final readonly class GenerateEmbeddingHandler
{
    public function __construct(
        private DocumentRepositoryInterface $documentRepository,
        private EmbeddingPort $embeddingPort,
    ) {}

    public function handle(GenerateEmbeddingCommand $command): void
    {
        $document = $this->documentRepository->findById(new DocumentId($command->documentId));

        if ($document === null) {
            throw new \InvalidArgumentException("Document not found: {$command->documentId}");
        }

        if ($document->textContent() === null) {
            throw new \LogicException('Document has no text content to embed');
        }

        $values = $this->embeddingPort->embed($document->textContent());
        $embedding = new EmbeddingVector($values);

        $document->attachEmbedding($embedding);
        $this->documentRepository->save($document);
    }
}
