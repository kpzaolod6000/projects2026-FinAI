<?php

declare(strict_types=1);

namespace Domain\Tenant;

interface TenantRepositoryInterface
{
    public function save(Tenant $tenant): void;

    public function findById(TenantId $id): ?Tenant;
}
