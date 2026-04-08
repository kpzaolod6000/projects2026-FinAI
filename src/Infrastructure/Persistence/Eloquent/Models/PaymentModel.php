<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Models;

use Domain\Payment\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class PaymentModel extends Model
{
    use HasUuids;

    protected $table = 'payments';

    protected $fillable = [
        'id',
        'tenant_id',
        'amount',
        'currency',
        'status',
        'provider',
        'external_id',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'raw_payload' => 'array',
        ];
    }
}
