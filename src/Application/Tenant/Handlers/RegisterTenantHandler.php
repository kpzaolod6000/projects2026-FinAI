<?php

declare(strict_types=1);

namespace Application\Tenant\Handlers;

use Application\Tenant\Commands\RegisterTenantCommand;
use Domain\Tenant\Plan;
use Domain\Tenant\Tenant;
use Domain\Tenant\TenantId;
use Domain\Tenant\TenantRepositoryInterface;
use Illuminate\Support\Str;

final readonly class RegisterTenantHandler
{
    public function __construct(
        private TenantRepositoryInterface $tenantRepository,
    ) {}

    public function handle(RegisterTenantCommand $command): Tenant
    {
        $tenant = Tenant::create(
            id: new TenantId(Str::uuid()->toString()),
            name: $command->name,
            plan: Plan::from($command->plan),
        );

        $this->tenantRepository->save($tenant);

        return $tenant;
    }
}
