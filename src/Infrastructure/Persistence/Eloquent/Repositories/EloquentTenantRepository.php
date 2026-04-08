<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Repositories;

use Domain\Tenant\Plan;
use Domain\Tenant\Tenant;
use Domain\Tenant\TenantId;
use Domain\Tenant\TenantRepositoryInterface;
use Infrastructure\Persistence\Eloquent\Models\TenantModel;

final readonly class EloquentTenantRepository implements TenantRepositoryInterface
{
    public function save(Tenant $tenant): void
    {
        TenantModel::query()->updateOrCreate(
            ['id' => $tenant->id()->value],
            [
                'name' => $tenant->name(),
                'plan' => $tenant->plan()->value,
            ],
        );
    }

    public function findById(TenantId $id): ?Tenant
    {
        $model = TenantModel::query()->find($id->value);

        if ($model === null) {
            return null;
        }

        return Tenant::reconstitute(
            id: new TenantId($model->id),
            name: $model->name,
            plan: Plan::from($model->plan->value),
            createdAt: new \DateTimeImmutable($model->created_at->toDateTimeString()),
        );
    }
}
