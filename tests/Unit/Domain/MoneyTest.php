<?php

declare(strict_types=1);

use Domain\Payment\Money;

it('creates a valid Money value object', function () {
    $money = new Money(1000, 'USD');

    expect($money->amount)->toBe(1000)
        ->and($money->currency)->toBe('USD');
});

it('considers two Money objects with same values as equal', function () {
    $money1 = new Money(1000, 'USD');
    $money2 = new Money(1000, 'USD');

    expect($money1->equals($money2))->toBeTrue();
});

it('considers two Money objects with different values as not equal', function () {
    $money1 = new Money(1000, 'USD');
    $money2 = new Money(2000, 'USD');

    expect($money1->equals($money2))->toBeFalse();
});

it('rejects negative amounts', function () {
    new Money(-100, 'USD');
})->throws(InvalidArgumentException::class, 'Amount cannot be negative');

it('rejects invalid currency codes', function () {
    new Money(100, 'US');
})->throws(InvalidArgumentException::class, 'Currency must be a 3-letter ISO code');
