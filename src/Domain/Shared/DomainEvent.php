<?php

declare(strict_types=1);

namespace Domain\Shared;

abstract readonly class DomainEvent
{
    public \DateTimeImmutable $occurredAt;

    public function __construct()
    {
        $this->occurredAt = new \DateTimeImmutable;
    }
}
