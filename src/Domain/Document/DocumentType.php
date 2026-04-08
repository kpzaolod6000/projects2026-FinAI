<?php

declare(strict_types=1);

namespace Domain\Document;

enum DocumentType: string
{
    case PDF = 'pdf';
    case CSV = 'csv';
    case Excel = 'excel';
    case Image = 'image';
}
