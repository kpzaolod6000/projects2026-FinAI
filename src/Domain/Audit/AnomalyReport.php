<?php

declare(strict_types=1);

namespace Domain\Audit;

use Domain\Audit\Events\AnomalyFound;
use Domain\Document\DocumentId;
use Domain\Shared\Entity;
use Domain\Shared\UuidValueObject;
use Domain\Tenant\TenantId;

final class AnomalyReport extends Entity
{
    private function __construct(
        private readonly AnomalyReportId $anomalyReportId,
        private readonly TenantId $tenantId,
        private readonly DocumentId $documentId,
        private readonly AnomalyType $type,
        private readonly string $description,
        private readonly float $confidence,
        private readonly \DateTimeImmutable $detectedAt,
    ) {}

    public static function create(
        AnomalyReportId $id,
        TenantId $tenantId,
        DocumentId $documentId,
        AnomalyType $type,
        string $description,
        float $confidence,
    ): self {
        $report = new self($id, $tenantId, $documentId, $type, $description, $confidence, new \DateTimeImmutable);
        $report->recordEvent(new AnomalyFound($id, $tenantId, $documentId, $type));

        return $report;
    }

    public static function reconstitute(
        AnomalyReportId $id,
        TenantId $tenantId,
        DocumentId $documentId,
        AnomalyType $type,
        string $description,
        float $confidence,
        \DateTimeImmutable $detectedAt,
    ): self {
        return new self($id, $tenantId, $documentId, $type, $description, $confidence, $detectedAt);
    }

    public function id(): UuidValueObject
    {
        return $this->anomalyReportId;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function documentId(): DocumentId
    {
        return $this->documentId;
    }

    public function type(): AnomalyType
    {
        return $this->type;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function confidence(): float
    {
        return $this->confidence;
    }

    public function detectedAt(): \DateTimeImmutable
    {
        return $this->detectedAt;
    }
}
