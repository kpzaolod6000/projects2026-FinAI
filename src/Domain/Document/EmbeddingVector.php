<?php

declare(strict_types=1);

namespace Domain\Document;

use Domain\Shared\ValueObject;

final readonly class EmbeddingVector extends ValueObject
{
    public const int DIMENSIONS = 1536;

    /**
     * @param  float[]  $values
     */
    public function __construct(
        public array $values,
        public int $dimensions = self::DIMENSIONS,
    ) {
        if (count($this->values) !== $this->dimensions) {
            throw new \InvalidArgumentException(
                "Expected {$this->dimensions} dimensions, got ".count($this->values),
            );
        }
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->values === $other->values;
    }

    /** @return float[] */
    public function toArray(): array
    {
        return $this->values;
    }
}
