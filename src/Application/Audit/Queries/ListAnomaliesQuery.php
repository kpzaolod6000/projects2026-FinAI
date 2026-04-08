<?php

declare(strict_types=1);

namespace Application\Audit\Queries;

final readonly class ListAnomaliesQuery
{
    public function __construct(
        public string $tenantId,
    ) {}
}
