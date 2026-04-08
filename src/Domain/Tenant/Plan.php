<?php

declare(strict_types=1);

namespace Domain\Tenant;

enum Plan: string
{
    case Free = 'free';
    case Pro = 'pro';
    case Enterprise = 'enterprise';
}
