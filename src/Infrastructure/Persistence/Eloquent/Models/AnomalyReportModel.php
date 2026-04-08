<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Models;

use Domain\Audit\AnomalyType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class AnomalyReportModel extends Model
{
    use HasUuids;

    protected $table = 'anomaly_reports';

    protected $fillable = [
        'id',
        'tenant_id',
        'document_id',
        'type',
        'description',
        'confidence',
        'detected_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => AnomalyType::class,
            'confidence' => 'float',
            'detected_at' => 'immutable_datetime',
        ];
    }
}
