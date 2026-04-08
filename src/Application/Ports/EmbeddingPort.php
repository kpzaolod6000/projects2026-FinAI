<?php

declare(strict_types=1);

namespace Application\Ports;

interface EmbeddingPort
{
    /** @return float[] */
    public function embed(string $text): array;
}
