<?php declare(strict_types=1);

return [
    'ok' => [
        'iterations' => 2,
        'samples' => 1,
        'warmup' => 0,
        'run' => static fn (mixed $state, int $i): mixed => null,
    ],
    'optional' => [
        'optional' => true,
        'iterations' => 1,
        'samples' => 1,
        'warmup' => 0,
        'run' => static fn (mixed $state, int $i): mixed => null,
    ],
];
