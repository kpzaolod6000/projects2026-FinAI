<?php

declare(strict_types=1);

namespace Domain\Payment;

final readonly class PaymentWebhookData
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public string $provider,
        public string $externalId,
        public array $rawPayload,
    ) {}
}
