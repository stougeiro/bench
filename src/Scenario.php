<?php declare(strict_types=1);

namespace STDW\Bench;

use Closure;
use InvalidArgumentException;

final readonly class Scenario
{
    public function __construct(
        public Closure $run,
        public ?Closure $setup = null,
        public ?Closure $teardown = null,
        public int $iterations = 1000,
        public int $samples = 5,
        public int $warmup = 10,
        public bool $optional = false,
    ) {
        if ($this->iterations < 1) {
            throw new InvalidArgumentException('Scenario iterations must be at least 1.');
        }

        if ($this->samples < 1) {
            throw new InvalidArgumentException('Scenario samples must be at least 1.');
        }

        if ($this->warmup < 0) {
            throw new InvalidArgumentException('Scenario warmup must be at least 0.');
        }
    }


    public static function make(
        Closure $run,
        ?Closure $setup = null,
        ?Closure $teardown = null,
        int $iterations = 1000,
        int $samples = 5,
        int $warmup = 10,
        bool $optional = false,
    ): self {
        return new self(
            run: $run,
            setup: $setup,
            teardown: $teardown,
            iterations: $iterations,
            samples: $samples,
            warmup: $warmup,
            optional: $optional,
        );
    }
}
