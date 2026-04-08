<?php

declare(strict_types=1);

namespace Application\Tenant\Commands;

final readonly class RegisterTenantCommand
{
    public function __construct(
        public string $name,
        public string $plan = 'free',
    ) {}
}
