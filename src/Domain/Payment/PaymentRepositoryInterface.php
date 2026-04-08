<?php

declare(strict_types=1);

namespace Domain\Payment;

interface PaymentRepositoryInterface
{
    public function save(Payment $payment): void;

    public function findById(PaymentId $id): ?Payment;
}
