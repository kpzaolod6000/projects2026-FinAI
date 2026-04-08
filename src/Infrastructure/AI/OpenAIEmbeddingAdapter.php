<?php

declare(strict_types=1);

namespace Infrastructure\AI;

use Application\Ports\EmbeddingPort;
use OpenAI\Contracts\ClientContract;

final readonly class OpenAIEmbeddingAdapter implements EmbeddingPort
{
    public function __construct(
        private ClientContract $client,
    ) {}

    /** @return float[] */
    public function embed(string $text): array
    {
        $response = $this->client->embeddings()->create([
            'model' => 'text-embedding-3-small',
            'input' => $text,
        ]);

        return $response->embeddings[0]->embedding;
    }
}
