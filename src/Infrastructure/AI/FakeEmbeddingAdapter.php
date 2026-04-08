<?php

declare(strict_types=1);

namespace Infrastructure\AI;

use Application\Ports\EmbeddingPort;
use Domain\Document\EmbeddingVector;

final readonly class FakeEmbeddingAdapter implements EmbeddingPort
{
    /** @return float[] */
    public function embed(string $text): array
    {
        return array_fill(0, EmbeddingVector::DIMENSIONS, 0.0);
    }
}
