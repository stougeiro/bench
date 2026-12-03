[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# Simple Bench

A lightweight, dependency-free exploratory benchmark harness for PHP libraries.
It measures scenarios, reports comparable metrics, and helps identify bottlenecks
and evaluate security/performance tradeoffs.

Simple Bench is intentionally **not** a CI gate. It has no thresholds and never
fails because a number changed. Use it for observation and comparison, not as a
blocking regression test.

## ✨ Features

- **Simple scenario contract**  
  Define setup, run, and teardown callbacks in a PHP file.

- **Comparable metrics**  
  Average, median, p95, min/max, ops/sec, peak memory, and memory delta.

- **Human and JSON output**  
  Readable tables for exploration; stable JSON for saving and comparing baselines.

- **Baseline comparison**  
  Compare a current run against a previous JSON file on the same machine/PHP.

- **Optional scenarios**  
  Skip expensive or side-effect-heavy scenarios unless explicitly requested.

- **No dependencies at runtime**  
  Uses only PHP's `hrtime()` and memory functions.

## 📦 Installation

Install as a development dependency:

```bash
composer require --dev stougeiro/bench
```

## 🚀 Usage

Create `bench/scenarios.php` in your package:

```php
<?php declare(strict_types=1);

return [
    'example.operation' => [
        'iterations' => 10000,
        'samples' => 5,
        'warmup' => 100,
        'run' => static fn (mixed $state, int $i): mixed => some_operation(),
    ],
];
```

Add a Composer script:

```json
"scripts": {
  "bench": "@php vendor/bin/bench --scenarios=bench/scenarios.php --package=your/package"
}
```

Run it:

```bash
composer bench
composer bench -- --filter=example
composer bench -- --json
composer bench -- --save=bench-baseline.json
composer bench -- --baseline=bench-baseline.json
composer bench -- --include-optional
```

## Scenario contract

```php
[
    'name' => [
        'iterations' => 1000,   // optional, default 1000
        'samples' => 5,         // optional, default 5
        'warmup' => 10,         // optional, default 10
        'optional' => false,    // optional, skipped unless requested
        'setup' => fn (): mixed => prepare(),
        'run' => fn (mixed $state, int $i): mixed => operation($state),
        'teardown' => fn (mixed $state): void => cleanup($state),
    ],
];
```

`setup` and `teardown` run outside the measured window. Use them for temporary
directories, handlers, fixtures, and cleanup.

## CLI options

| Option | Description |
|---|---|
| `--scenarios=file.php` | Scenario file path; defaults to `bench/scenarios.php` |
| `--package=name` | Package name shown in the report |
| `--filter=text` | Run only scenarios whose names contain the text |
| `--iterations=N` | Override iterations |
| `--samples=N` | Override sample count |
| `--warmup=N` | Override warmup |
| `--save=file.json` | Save the current report |
| `--baseline=file.json` | Compare against a previous report |
| `--include-optional` | Include optional scenarios |
| `--json` | Print JSON instead of a table |
| `--help` | Show help |

## Measurement rules

- Run with PCOV and Xdebug disabled.
- Compare only on the same machine and PHP version.
- Treat sub-microsecond results as directional; increase samples/iterations.
- Keep baselines local; do not commit machine-specific results.
- Read results through **security → performance**: measure the cost of
  protections, never remove them just to improve a number.

## 🧠 Why?

Performance work needs a starting point, not a premature gate. Simple Bench
provides a small, predictable way to measure scenarios and compare runs without
adding a benchmark framework or forcing thresholds into CI.

If a number looks suspicious, improve the scenario and repeat the measurement
before changing production code.

## 🤝 Contributions

Contributions are welcome.
Feel free to open issues or submit pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
