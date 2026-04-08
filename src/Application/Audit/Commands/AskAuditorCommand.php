<?php

declare(strict_types=1);

namespace Application\Audit\Commands;

final readonly class AskAuditorCommand
{
    public function __construct(
        public string $tenantId,
        public string $question,
    ) {}
}
