<?php

declare(strict_types=1);

namespace Domain\Audit;

enum AnomalyType: string
{
    case DuplicatePayment = 'duplicate_payment';
    case UnusualAmount = 'unusual_amount';
    case MissingDocument = 'missing_document';
    case DateDiscrepancy = 'date_discrepancy';
    case UnauthorizedTransaction = 'unauthorized_transaction';
}
