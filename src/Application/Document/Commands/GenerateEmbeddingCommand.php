<?php

declare(strict_types=1);

namespace Application\Document\Commands;

final readonly class GenerateEmbeddingCommand
{
    public function __construct(
        public string $documentId,
    ) {}
}
