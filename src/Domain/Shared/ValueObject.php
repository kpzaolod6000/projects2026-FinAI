<?php

declare(strict_types=1);

namespace Domain\Shared;

abstract readonly class ValueObject
{
    abstract public function equals(self $other): bool;
}
