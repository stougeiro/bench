<?php declare(strict_types=1);

use STDW\Bench\Scenario;

it('creates a scenario with defaults', function () {
    $scenario = Scenario::make(run: static fn (mixed $state, int $i): mixed => null);

    expect($scenario->iterations)->toBe(1000)
        ->and($scenario->samples)->toBe(5)
        ->and($scenario->warmup)->toBe(10)
        ->and($scenario->optional)->toBeFalse()
        ->and($scenario->setup)->toBeNull()
        ->and($scenario->teardown)->toBeNull();
});

it('creates a full scenario', function () {
    $setup = static fn (): mixed => null;
    $run = static fn (mixed $state, int $i): mixed => null;
    $teardown = static function (mixed $state): void {};

    $scenario = Scenario::make(
        run: $run,
        setup: $setup,
        teardown: $teardown,
        iterations: 10,
        samples: 2,
        warmup: 1,
        optional: true,
    );

    expect($scenario->run)->toBe($run)
        ->and($scenario->setup)->toBe($setup)
        ->and($scenario->teardown)->toBe($teardown)
        ->and($scenario->iterations)->toBe(10)
        ->and($scenario->samples)->toBe(2)
        ->and($scenario->warmup)->toBe(1)
        ->and($scenario->optional)->toBeTrue();
});

it('rejects invalid iteration counts', function () {
    Scenario::make(iterations: 0, run: static fn (mixed $state, int $i): mixed => null);
})->throws(InvalidArgumentException::class, 'Scenario iterations must be at least 1.');

it('rejects invalid sample counts', function () {
    Scenario::make(samples: 0, run: static fn (mixed $state, int $i): mixed => null);
})->throws(InvalidArgumentException::class, 'Scenario samples must be at least 1.');

it('rejects negative warmup', function () {
    Scenario::make(warmup: -1, run: static fn (mixed $state, int $i): mixed => null);
})->throws(InvalidArgumentException::class, 'Scenario warmup must be at least 0.');
