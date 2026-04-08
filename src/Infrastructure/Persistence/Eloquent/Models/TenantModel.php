<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Models;

use Domain\Tenant\Plan;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class TenantModel extends Model
{
    use HasUuids;

    protected $table = 'tenants';

    protected $fillable = [
        'id',
        'name',
        'plan',
    ];

    protected function casts(): array
    {
        return [
            'plan' => Plan::class,
        ];
    }
}
