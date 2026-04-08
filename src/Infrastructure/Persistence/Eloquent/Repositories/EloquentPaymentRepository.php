<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Repositories;

use Domain\Payment\Money;
use Domain\Payment\Payment;
use Domain\Payment\PaymentId;
use Domain\Payment\PaymentRepositoryInterface;
use Domain\Payment\PaymentStatus;
use Domain\Payment\PaymentWebhookData;
use Domain\Tenant\TenantId;
use Infrastructure\Persistence\Eloquent\Models\PaymentModel;

final readonly class EloquentPaymentRepository implements PaymentRepositoryInterface
{
    public function save(Payment $payment): void
    {
        $attributes = [
            'tenant_id' => $payment->tenantId()->value,
            'amount' => $payment->amount()->amount,
            'currency' => $payment->amount()->currency,
            'status' => $payment->status()->value,
        ];

        if ($payment->webhookData() !== null) {
            $attributes['provider'] = $payment->webhookData()->provider;
            $attributes['external_id'] = $payment->webhookData()->externalId;
            $attributes['raw_payload'] = $payment->webhookData()->rawPayload;
        }

        PaymentModel::query()->updateOrCreate(
            ['id' => $payment->id()->value],
            $attributes,
        );
    }

    public function findById(PaymentId $id): ?Payment
    {
        $model = PaymentModel::query()->find($id->value);

        if ($model === null) {
            return null;
        }

        $webhookData = $model->provider !== null
            ? new PaymentWebhookData($model->provider, $model->external_id ?? '', $model->raw_payload ?? [])
            : null;

        return Payment::reconstitute(
            id: new PaymentId($model->id),
            tenantId: new TenantId($model->tenant_id),
            amount: new Money($model->amount, $model->currency),
            status: PaymentStatus::from($model->status instanceof PaymentStatus ? $model->status->value : $model->status),
            webhookData: $webhookData,
            createdAt: new \DateTimeImmutable($model->created_at->toDateTimeString()),
        );
    }
}
