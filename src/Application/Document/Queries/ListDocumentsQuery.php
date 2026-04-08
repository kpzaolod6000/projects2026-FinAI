<?php

declare(strict_types=1);

namespace Application\Document\Queries;

final readonly class ListDocumentsQuery
{
    public function __construct(
        public string $tenantId,
    ) {}
}
