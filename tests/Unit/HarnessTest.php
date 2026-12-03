<?php declare(strict_types=1);

use STDW\Bench\Harness;
use STDW\Bench\Scenario;

it('runs scenarios with setup, warmup, samples and teardown', function () {
    $runs = 0;
    $setups = 0;
    $teardowns = 0;

    $scenario = Scenario::make(
        iterations: 2,
        samples: 2,
        warmup: 1,
        setup: static function () use (&$setups): mixed {
            $setups++;

            return null;
        },
        run: static function (mixed $state, int $i) use (&$runs): void {
            $runs++;
        },
        teardown: static function (mixed $state) use (&$teardowns): void {
            $teardowns++;
        },
    );

    $report = (new Harness('test/package'))->run(['demo' => $scenario]);

    expect($runs)->toBe(6)
        ->and($setups)->toBe(2)
        ->and($teardowns)->toBe(2)
        ->and($report['package'])->toBe('test/package')
        ->and($report['results']['demo'])->toHaveKeys([
            'iterations', 'samples', 'warmup', 'avg_ms', 'median_ms', 'p95_ms',
            'min_ms', 'max_ms', 'ops_per_sec', 'peak_memory_bytes', 'memory_delta_bytes',
        ])
        ->and($report['results']['demo']['iterations'])->toBe(2)
        ->and($report['results']['demo']['samples'])->toBe(2);
});

it('skips optional scenarios unless requested', function () {
    $scenarios = [
        'normal' => Scenario::make(run: static fn (mixed $state, int $i): mixed => null),
        'optional' => Scenario::make(optional: true, run: static fn (mixed $state, int $i): mixed => null),
    ];
    $harness = new Harness('test/package');

    expect($harness->run($scenarios)['results'])->toHaveKey('normal')
        ->and($harness->run($scenarios)['results'])->not->toHaveKey('optional')
        ->and($harness->run($scenarios, ['include_optional' => true])['results'])->toHaveKey('optional');
});

it('filters scenarios by name', function () {
    $report = (new Harness('test/package'))->run([
        'alpha' => Scenario::make(run: static fn (mixed $state, int $i): mixed => null),
        'beta' => Scenario::make(run: static fn (mixed $state, int $i): mixed => null),
    ], ['filter' => 'alp']);

    expect($report['results'])->toHaveKey('alpha')
        ->and($report['results'])->not->toHaveKey('beta');
});

it('overrides scenario iteration settings', function () {
    $report = (new Harness('test/package'))->run([
        'demo' => Scenario::make(
            iterations: 10,
            samples: 10,
            warmup: 10,
            run: static fn (mixed $state, int $i): mixed => null,
        ),
    ], ['iterations' => 1, 'samples' => 1, 'warmup' => 0]);

    expect($report['results']['demo']['iterations'])->toBe(1)
        ->and($report['results']['demo']['samples'])->toBe(1)
        ->and($report['results']['demo']['warmup'])->toBe(0);
});

it('normalizes invalid option values', function () {
    $report = (new Harness('test/package'))->run([
        'demo' => Scenario::make(run: static fn (mixed $state, int $i): mixed => null),
    ], ['iterations' => '5', 'samples' => [], 'warmup' => -2]);

    expect($report['results']['demo']['iterations'])->toBe(5)
        ->and($report['results']['demo']['samples'])->toBe(1)
        ->and($report['results']['demo']['warmup'])->toBe(0);
});

it('rejects non-scenario entries', function () {
    (new Harness('test/package'))->run(['invalid' => []]);
})->throws(InvalidArgumentException::class, "Scenario 'invalid' must be an instance of");

it('renders an empty table when no scenarios match', function () {
    expect((new Harness('test/package'))->table(['results' => []]))->toContain('No scenarios matched');
});

it('renders a table with KB memory columns', function () {
    $report = (new Harness('test/package'))->run([
        'demo' => Scenario::make(
            iterations: 1,
            samples: 1,
            warmup: 0,
            run: static fn (mixed $state, int $i): mixed => null,
        ),
    ]);
    $table = (new Harness('test/package'))->table($report);

    expect($table)->toContain('demo')
        ->and($table)->toContain('peak KB')
        ->and($table)->toContain('delta KB');
});

it('compares matching scenarios and ignores unmatched ones', function () {
    $comparison = (new Harness('test/package'))->comparison(
        ['results' => ['a' => ['avg_ms' => 2.0]]],
        ['results' => ['a' => ['avg_ms' => 1.0], 'b' => ['avg_ms' => 1.0]]]
    );

    expect($comparison)->toContain('a')
        ->and($comparison)->toContain('100.00%')
        ->and($comparison)->not->toContain('b ');
});

it('reports when there is nothing to compare', function () {
    expect((new Harness('test/package'))->comparison([], []))->toContain('No comparable scenarios');
});
