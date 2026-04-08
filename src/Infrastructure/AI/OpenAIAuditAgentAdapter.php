<?php

declare(strict_types=1);

namespace Infrastructure\AI;

use Application\Ports\AuditAgentPort;
use OpenAI\Contracts\ClientContract;

final readonly class OpenAIAuditAgentAdapter implements AuditAgentPort
{
    public function __construct(
        private ClientContract $client,
    ) {}

    /** @return \Generator<int, string, void, void> */
    public function ask(string $question, array $context): \Generator
    {
        $contextText = implode("\n\n---\n\n", $context);

        $systemPrompt = <<<PROMPT
        You are a financial auditor AI assistant. You analyze financial documents and provide insights about anomalies, discrepancies, and compliance issues.

        Use the following document excerpts as context to answer the user's question. If the context doesn't contain relevant information, say so clearly.

        DOCUMENT CONTEXT:
        {$contextText}
        PROMPT;

        $stream = $this->client->chat()->createStreamed([
            'model' => 'gpt-4o',
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $question],
            ],
            'temperature' => 0.3,
            'max_tokens' => 2048,
        ]);

        foreach ($stream as $response) {
            $delta = $response->choices[0]->delta->content ?? '';
            if ($delta !== '') {
                yield $delta;
            }
        }
    }
}
