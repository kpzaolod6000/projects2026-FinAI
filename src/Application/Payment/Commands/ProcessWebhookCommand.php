<?php

declare(strict_types=1);

namespace Application\Payment\Commands;

final readonly class ProcessWebhookCommand
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public string $paymentId,
        public string $provider,
        public string $externalId,
        public array $rawPayload,
    ) {}
}
