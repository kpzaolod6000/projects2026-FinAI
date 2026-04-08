<?php

declare(strict_types=1);

namespace Application\Payment\Handlers;

use Application\Payment\Commands\ProcessWebhookCommand;
use Domain\Payment\PaymentId;
use Domain\Payment\PaymentRepositoryInterface;
use Domain\Payment\PaymentWebhookData;

final readonly class ProcessWebhookHandler
{
    public function __construct(
        private PaymentRepositoryInterface $paymentRepository,
    ) {}

    public function handle(ProcessWebhookCommand $command): void
    {
        $payment = $this->paymentRepository->findById(new PaymentId($command->paymentId));

        if ($payment === null) {
            throw new \InvalidArgumentException("Payment not found: {$command->paymentId}");
        }

        $webhookData = new PaymentWebhookData(
            provider: $command->provider,
            externalId: $command->externalId,
            rawPayload: $command->rawPayload,
        );

        $payment->markAsCompleted($webhookData);
        $this->paymentRepository->save($payment);
    }
}
