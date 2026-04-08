<?php

declare(strict_types=1);

namespace Domain\Payment;

use Domain\Payment\Events\PaymentProcessed;
use Domain\Shared\Entity;
use Domain\Shared\UuidValueObject;
use Domain\Tenant\TenantId;

final class Payment extends Entity
{
    private function __construct(
        private readonly PaymentId $paymentId,
        private readonly TenantId $tenantId,
        private readonly Money $amount,
        private PaymentStatus $status,
        private ?PaymentWebhookData $webhookData,
        private readonly \DateTimeImmutable $createdAt,
    ) {}

    public static function create(
        PaymentId $id,
        TenantId $tenantId,
        Money $amount,
    ): self {
        return new self($id, $tenantId, $amount, PaymentStatus::Pending, null, new \DateTimeImmutable);
    }

    public static function reconstitute(
        PaymentId $id,
        TenantId $tenantId,
        Money $amount,
        PaymentStatus $status,
        ?PaymentWebhookData $webhookData,
        \DateTimeImmutable $createdAt,
    ): self {
        return new self($id, $tenantId, $amount, $status, $webhookData, $createdAt);
    }

    public function markAsCompleted(PaymentWebhookData $webhookData): void
    {
        $this->status = PaymentStatus::Completed;
        $this->webhookData = $webhookData;
        $this->recordEvent(new PaymentProcessed($this->paymentId, $this->tenantId));
    }

    public function markAsFailed(): void
    {
        $this->status = PaymentStatus::Failed;
    }

    public function id(): UuidValueObject
    {
        return $this->paymentId;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function amount(): Money
    {
        return $this->amount;
    }

    public function status(): PaymentStatus
    {
        return $this->status;
    }

    public function webhookData(): ?PaymentWebhookData
    {
        return $this->webhookData;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
