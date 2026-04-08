<?php

declare(strict_types=1);

namespace Domain\Document;

enum DocumentStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Processed = 'processed';
    case Failed = 'failed';
}
