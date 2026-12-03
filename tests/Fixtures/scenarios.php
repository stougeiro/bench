<?php declare(strict_types=1);

use STDW\Bench\Scenario;

return [
    'ok' => Scenario::make(
        iterations: 2,
        samples: 1,
        warmup: 0,
        run: static fn (mixed $state, int $i): mixed => null,
    ),
    'optional' => Scenario::make(
        iterations: 1,
        samples: 1,
        warmup: 0,
        optional: true,
        run: static fn (mixed $state, int $i): mixed => null,
    ),
];
