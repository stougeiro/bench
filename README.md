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
fails because a number changed.

📘 **Detailed guide:** [USAGE.md](USAGE.md)

## ✨ Features

- **Simple `Scenario` object** — setup, run, teardown, iterations, samples, and
  optional scenarios in one readable value.
- **Comparable metrics** — average, median, p95, min/max, ops/sec, peak memory,
  and memory delta.
- **Human and JSON output** — tables for exploration, JSON for baselines.
- **Baseline comparison** — compare runs on the same machine and PHP version.
- **Optional scenarios** — skip expensive or side-effect-heavy scenarios.
- **No runtime dependencies** — uses only PHP's timing and memory functions.

## 📦 Installation

```bash
composer require --dev stougeiro/bench
```

## 🚀 Quick start

Create `bench/scenarios.php`:

```php
<?php declare(strict_types=1);

use STDW\Bench\Scenario;

return [
    'example.operation' => Scenario::make(
        iterations: 10_000,
        samples: 5,
        warmup: 100,
        run: static fn (mixed $state, int $i): mixed => some_operation(),
    ),
];
```

Add a Composer script:

```json
"scripts": {
  "bench": "@php vendor/bin/bench --scenarios=bench/scenarios.php --package=your/package"
}
```

Run:

```bash
composer bench
composer bench -- --filter=example
composer bench -- --json
composer bench -- --save=bench-baseline.json
composer bench -- --baseline=bench-baseline.json
```

## 🧩 Scenario shape

```php
'name' => Scenario::make(
    run: static fn (mixed $state, int $i): mixed => operation($state),
    setup: static fn (): mixed => prepare(),
    teardown: static fn (mixed $state): void => cleanup($state),
    iterations: 1000,
    samples: 5,
    warmup: 10,
    optional: false,
),
```

`setup` and `teardown` run outside the measured window. Use them for temporary
directories, handlers, fixtures, and cleanup.

See [USAGE.md](USAGE.md) for lifecycle details, fixtures, repeated scenarios,
baseline comparison, and the agent workflow.

## 🧠 Why?

Performance work needs a starting point, not a premature gate. Simple Bench
provides a small, predictable way to measure scenarios and compare runs without
adding a benchmark framework or forcing thresholds into CI.

## 🤝 Contributions

Contributions are welcome.
Feel free to open issues or submit pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
