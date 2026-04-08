<?php

declare(strict_types=1);

namespace App\Enums;

enum QueueName: string
{
    case Default = 'default';
    case Embeddings = 'embeddings';
    case Audit = 'audit';
    case Payments = 'payments';
}
