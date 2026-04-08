<?php

declare(strict_types=1);

use Domain\Document\EmbeddingVector;

it('creates a valid embedding vector', function () {
    $values = array_fill(0, 1536, 0.1);
    $vector = new EmbeddingVector($values);

    expect($vector->dimensions)->toBe(1536)
        ->and($vector->values)->toHaveCount(1536);
});

it('throws on wrong dimension count', function () {
    new EmbeddingVector([0.1, 0.2, 0.3]);
})->throws(InvalidArgumentException::class, 'Expected 1536 dimensions, got 3');

it('supports equality check', function () {
    $values = array_fill(0, 1536, 0.5);
    $v1 = new EmbeddingVector($values);
    $v2 = new EmbeddingVector($values);

    expect($v1->equals($v2))->toBeTrue();
});
