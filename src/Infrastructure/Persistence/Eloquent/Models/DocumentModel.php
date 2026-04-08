<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Models;

use Domain\Document\DocumentStatus;
use Domain\Document\DocumentType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Pgvector\Laravel\Vector;

final class DocumentModel extends Model
{
    use HasUuids;

    protected $table = 'documents';

    protected $fillable = [
        'id',
        'tenant_id',
        'original_name',
        'storage_path',
        'type',
        'status',
        'text_content',
        'embedding',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => DocumentStatus::class,
            'embedding' => Vector::class,
            'uploaded_at' => 'immutable_datetime',
        ];
    }
}
