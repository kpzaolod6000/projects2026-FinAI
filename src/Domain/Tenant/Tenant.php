<?php

declare(strict_types=1);

namespace Domain\Tenant;

use Domain\Shared\Entity;
use Domain\Shared\UuidValueObject;
use Domain\Tenant\Events\TenantRegistered;

final class Tenant extends Entity
{
    private function __construct(
        private readonly TenantId $tenantId,
        private readonly string $name,
        private Plan $plan,
        private readonly \DateTimeImmutable $createdAt,
    ) {}

    public static function create(TenantId $id, string $name, Plan $plan): self
    {
        $tenant = new self($id, $name, $plan, new \DateTimeImmutable);
        $tenant->recordEvent(new TenantRegistered($id, $name));

        return $tenant;
    }

    public static function reconstitute(TenantId $id, string $name, Plan $plan, \DateTimeImmutable $createdAt): self
    {
        return new self($id, $name, $plan, $createdAt);
    }

    public function id(): UuidValueObject
    {
        return $this->tenantId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function plan(): Plan
    {
        return $this->plan;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function upgradePlan(Plan $plan): void
    {
        $this->plan = $plan;
    }
}
