<?php

declare(strict_types=1);

namespace Domain\Shared;

abstract class Entity
{
    /** @var DomainEvent[] */
    private array $domainEvents = [];

    abstract public function id(): UuidValueObject;

    public function equals(self $other): bool
    {
        return $this->id()->equals($other->id());
    }

    protected function recordEvent(DomainEvent $event): void
    {
        $this->domainEvents[] = $event;
    }

    /** @return DomainEvent[] */
    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
}
