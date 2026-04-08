<?php

declare(strict_types=1);

namespace Application\Ports;

interface AuditAgentPort
{
    /**
     * Ask the audit agent a question with document context.
     *
     * @param  string[]  $context  Document text excerpts for RAG
     * @return \Generator<int, string, void, void> Yields streaming text chunks
     */
    public function ask(string $question, array $context): \Generator;
}
