<?php

declare(strict_types=1);

namespace Domain\Shared;

abstract readonly class UuidValueObject extends ValueObject
{
    public function __construct(
        public string $value,
    ) {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $this->value)) {
            throw new \InvalidArgumentException("Invalid UUID: {$this->value}");
        }
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof static && $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
