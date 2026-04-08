<?php

declare(strict_types=1);

namespace Domain\Tenant\Events;

use Domain\Shared\DomainEvent;
use Domain\Tenant\TenantId;

final readonly class TenantRegistered extends DomainEvent
{
    public function __construct(
        public TenantId $tenantId,
        public string $tenantName,
    ) {
        parent::__construct();
    }
}
