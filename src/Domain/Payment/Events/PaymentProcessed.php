<?php

declare(strict_types=1);

namespace Domain\Payment\Events;

use Domain\Payment\PaymentId;
use Domain\Shared\DomainEvent;
use Domain\Tenant\TenantId;

final readonly class PaymentProcessed extends DomainEvent
{
    public function __construct(
        public PaymentId $paymentId,
        public TenantId $tenantId,
    ) {
        parent::__construct();
    }
}
