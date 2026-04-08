<?php

declare(strict_types=1);

namespace Application\Audit\Handlers;

use Application\Audit\Commands\AskAuditorCommand;
use Application\Ports\AuditAgentPort;
use Application\Ports\EmbeddingPort;
use Domain\Document\DocumentRepositoryInterface;
use Domain\Document\EmbeddingVector;
use Domain\Tenant\TenantId;

final readonly class AskAuditorHandler
{
    public function __construct(
        private DocumentRepositoryInterface $documentRepository,
        private EmbeddingPort $embeddingPort,
        private AuditAgentPort $auditAgent,
    ) {}

    /** @return \Generator<int, string, void, void> */
    public function handle(AskAuditorCommand $command): \Generator
    {
        $queryValues = $this->embeddingPort->embed($command->question);
        $queryVector = new EmbeddingVector($queryValues);

        $documents = $this->documentRepository->searchByEmbedding(
            query: $queryVector,
            tenantId: new TenantId($command->tenantId),
            limit: 5,
        );

        $context = array_map(
            fn ($doc) => $doc->textContent() ?? '',
            $documents,
        );

        return $this->auditAgent->ask($command->question, array_filter($context));
    }
}
