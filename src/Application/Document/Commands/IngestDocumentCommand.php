<?php

declare(strict_types=1);

namespace Application\Document\Commands;

final readonly class IngestDocumentCommand
{
    public function __construct(
        public string $tenantId,
        public string $originalName,
        public string $storagePath,
        public string $type,
    ) {}
}
