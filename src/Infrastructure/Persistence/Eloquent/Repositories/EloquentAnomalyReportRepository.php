<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Repositories;

use Domain\Audit\AnomalyReport;
use Domain\Audit\AnomalyReportId;
use Domain\Audit\AnomalyReportRepositoryInterface;
use Domain\Audit\AnomalyType;
use Domain\Document\DocumentId;
use Domain\Tenant\TenantId;
use Infrastructure\Persistence\Eloquent\Models\AnomalyReportModel;

final readonly class EloquentAnomalyReportRepository implements AnomalyReportRepositoryInterface
{
    public function save(AnomalyReport $report): void
    {
        AnomalyReportModel::query()->updateOrCreate(
            ['id' => $report->id()->value],
            [
                'tenant_id' => $report->tenantId()->value,
                'document_id' => $report->documentId()->value,
                'type' => $report->type()->value,
                'description' => $report->description(),
                'confidence' => $report->confidence(),
                'detected_at' => $report->detectedAt(),
            ],
        );
    }

    /** @return AnomalyReport[] */
    public function findByTenantId(TenantId $tenantId): array
    {
        return AnomalyReportModel::query()
            ->where('tenant_id', $tenantId->value)
            ->orderByDesc('detected_at')
            ->get()
            ->map(fn (AnomalyReportModel $model) => $this->toDomainEntity($model))
            ->all();
    }

    /** @return AnomalyReport[] */
    public function findByDocumentId(DocumentId $documentId): array
    {
        return AnomalyReportModel::query()
            ->where('document_id', $documentId->value)
            ->orderByDesc('detected_at')
            ->get()
            ->map(fn (AnomalyReportModel $model) => $this->toDomainEntity($model))
            ->all();
    }

    private function toDomainEntity(AnomalyReportModel $model): AnomalyReport
    {
        return AnomalyReport::reconstitute(
            id: new AnomalyReportId($model->id),
            tenantId: new TenantId($model->tenant_id),
            documentId: new DocumentId($model->document_id),
            type: AnomalyType::from($model->type instanceof AnomalyType ? $model->type->value : $model->type),
            description: $model->description,
            confidence: $model->confidence,
            detectedAt: $model->detected_at instanceof \DateTimeImmutable
                ? $model->detected_at
                : new \DateTimeImmutable($model->detected_at),
        );
    }
}
