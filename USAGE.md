# Simple Bench — Usage

Simple Bench is an exploratory measurement tool. It answers “how expensive is
this scenario?” and “did it change?”. It does not enforce thresholds and is not
a CI gate.

## 1. Install

```bash
composer require --dev stougeiro/bench
```

## 2. Create a scenario file

Create `bench/scenarios.php` in your package:

```php
<?php declare(strict_types=1);

use STDW\Bench\Scenario;

return [
    'array.wrap' => Scenario::make(
        iterations: 100_000,
        run: static fn (): array => Arr::wrap('value'),
    ),
];
```

The array key is the scenario name shown by the CLI. Every value must be a
`Scenario` instance.

## 3. Scenario lifecycle

```php
'name' => Scenario::make(
    run: static fn (mixed $state, int $i): mixed => operation($state, $i),
    setup: static fn (): mixed => prepare(),
    teardown: static fn (mixed $state): void => cleanup($state),
    iterations: 1000,
    samples: 5,
    warmup: 10,
    optional: false,
),
```

- `run` is required.
- `setup` runs once per sample, outside the measured window.
- `teardown` runs once per sample, outside the measured window.
- `warmup` runs before the measured iterations.
- `iterations` is the number of measured calls per sample.
- `samples` is the number of independent measurements.
- `optional: true` skips the scenario unless `--include-optional` is passed.

## 4. Fixtures

Keep setup/teardown readable with a small fixture class:

```php
final class SessionFixture
{
    public function __construct(
        public readonly string $dir,
        public readonly TestableSession $session,
    ) { }

    public static function session(): self;
    public function cleanup(): void;
}
```

Scenario:

```php
'session.set_get_remove' => Scenario::make(
    iterations: 10_000,
    setup: static fn (): SessionFixture => SessionFixture::session(),
    run: static function (SessionFixture $fixture, int $i): void {
        $fixture->session->set("key_{$i}", $i);
        $fixture->session->get("key_{$i}");
        $fixture->session->remove("key_{$i}");
    },
    teardown: static fn (SessionFixture $fixture): void => $fixture->cleanup(),
),
```

Fixtures are package-specific. Put them under `bench/Support/` and add a dev
autoload mapping if needed.

## 5. Repeated scenarios

When several scenarios share a template, generate them with a function:

```php
$handlerScenarios = static function (string $prefix, callable $factory): array {
    return [
        "{$prefix}.write_close" => Scenario::make(
            iterations: 1000,
            setup: static fn (): HandlerFixture => HandlerFixture::create($factory),
            run: static function (HandlerFixture $fixture, int $i): void {
                $fixture->writeClose("bench_{$i}");
            },
            teardown: static fn (HandlerFixture $fixture): void => $fixture->cleanup(),
        ),
    ];
};

return [
    ...$handlerScenarios('file', static fn (string $dir) => new FileSessionHandler($dir)),
    ...$handlerScenarios('sqlite', static fn (string $dir) => new SqliteSessionHandler($dir)),
];
```

## 6. CLI

```bash
composer bench
composer bench -- --filter=session
composer bench -- --iterations=10000
composer bench -- --samples=5
composer bench -- --warmup=100
composer bench -- --json
composer bench -- --save=bench-baseline.json
composer bench -- --baseline=bench-baseline.json
composer bench -- --include-optional
composer bench -- --help
```

| Option | Description |
|---|---|
| `--scenarios=file.php` | Scenario file; default `bench/scenarios.php` |
| `--package=name` | Package name in the report |
| `--filter=text` | Run matching scenario names |
| `--iterations=N` | Override iterations |
| `--samples=N` | Override sample count |
| `--warmup=N` | Override warmup |
| `--save=file.json` | Save the report |
| `--baseline=file.json` | Compare against a saved report |
| `--include-optional` | Include optional scenarios |
| `--json` | Print JSON |
| `--help` | Show help |

## 7. Reading results

- `avg_ms`: average time per operation within samples.
- `median_ms`: median of sample averages.
- `p95_ms`: 95th percentile of sample averages.
- `ops_per_sec`: throughput derived from `avg_ms`.
- `peak KB` and `delta KB`: process peak and observed memory delta, both in KB.

Sub-microsecond results are directional. Increase iterations/samples before
drawing conclusions.

## 8. Baseline comparison

Save a baseline:

```bash
composer bench -- --save=bench-baseline.json
```

Compare later:

```bash
composer bench -- --baseline=bench-baseline.json
```

Comparison is only meaningful on the same machine and PHP version. Baseline
files are local; do not commit them.

## 9. Measurement rules

- Disable PCOV and Xdebug.
- Use the same machine/PHP for comparisons.
- Measure security checks; never remove them to improve numbers.
- Treat the benchmark as observation, not as a CI gate.
- Keep scenarios deterministic and clean up temporary resources.

## 10. Agent workflow

When asked to add a benchmark to a package:

1. Read this file completely.
2. Locate the package’s `composer.json` and confirm `stougeiro/bench` is in
   `require-dev`.
3. Create or update `bench/scenarios.php`.
4. Use `STDW\Bench\Scenario::make(...)` for every scenario.
5. Put reusable fixtures under `bench/Support/` and add a dev autoload mapping.
6. Add only scenarios that exercise behavior worth observing.
7. Include security-sensitive paths when relevant, without bypassing them.
8. Add the Composer script:

   ```json
   "bench": "@php vendor/bin/bench --scenarios=bench/scenarios.php --package=vendor/package"
   ```

9. Run `composer bench` and confirm every scenario executes.
10. Run the package’s normal test suite and coverage; do not weaken them.
11. Do not add thresholds, CI jobs, or fail-on-regression behavior.
12. Report which scenarios were added and any suspicious numbers.

Agent guardrails:

- Do not use the old array-based scenario format.
- Do not edit generated baseline files.
- Do not benchmark code that requires production credentials or real user data.
- Prefer temporary directories and fake/in-memory resources.
- Keep scenario names lowercase and dot-separated, e.g. `session.start`.
