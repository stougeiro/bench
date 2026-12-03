<?php declare(strict_types=1);

use STDW\Bench\Cli;

beforeEach(function () {
    $this->tempDir = sys_get_temp_dir() . '/stougeiro_bench_cli_' . uniqid('', true);

    if ( ! is_dir($this->tempDir)) {
        mkdir($this->tempDir, 0700, true);
    }
});

afterEach(function () {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($this->tempDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    if (is_dir($this->tempDir)) {
        rmdir($this->tempDir);
    }
});

function runCliQuietly(array $args): array
{
    set_error_handler(static fn (): bool => true);

    try {
        return runCli($args);
    } finally {
        restore_error_handler();
    }
}

function runCli(array $args): array
{
    ob_start();
    $code = (new Cli())->run($args);
    $output = ob_get_clean();

    return [$code, (string) $output];
}

it('runs scenarios and prints a human report', function () {
    $scenarios = __DIR__ . '/../Fixtures/scenarios.php';

    [$code, $output] = runCli(['bench', "--scenarios={$scenarios}", '--package=test/package', '--iterations=1', '--samples=1', '--warmup=0']);

    expect($code)->toBe(0)
        ->and($output)->toContain('Package: test/package')
        ->and($output)->toContain('ok')
        ->and($output)->not->toContain('optional');
});

it('prints JSON and includes optional scenarios when requested', function () {
    $scenarios = __DIR__ . '/../Fixtures/scenarios.php';

    [$code, $output] = runCli(['bench', "--scenarios={$scenarios}", '--package=test/package', '--include-optional', '--json']);

    $report = json_decode($output, true);

    expect($code)->toBe(0)
        ->and($report)->toBeArray()
        ->and($report['results'])->toHaveKey('optional');
});

it('saves and compares against a baseline', function () {
    $scenarios = __DIR__ . '/../Fixtures/scenarios.php';
    $baseline = $this->tempDir . '/baseline.json';
    $saved = $this->tempDir . '/saved.json';

    [$saveCode] = runCli(['bench', "--scenarios={$scenarios}", '--package=test/package', "--save={$saved}"]);
    [$compareCode, $output] = runCli(['bench', "--scenarios={$scenarios}", '--package=test/package', "--baseline={$saved}", '--json']);

    expect($saveCode)->toBe(0)
        ->and(is_file($saved))->toBeTrue()
        ->and($compareCode)->toBe(0)
        ->and($output)->toContain('ok');

    file_put_contents($baseline, '{"results":[]}');
    [$invalidCode] = runCli(['bench', "--scenarios={$scenarios}", "--baseline={$baseline}", '--json']);

    expect($invalidCode)->toBe(0);
});

it('supports help and unknown options', function () {
    [$helpCode, $helpOutput] = runCli(['bench', '--help']);
    [$unknownCode] = runCli(['bench', '--nope']);
    [$missingValueCode] = runCli(['bench', '--filter=']);

    expect($helpCode)->toBe(0)
        ->and($helpOutput)->toContain('Simple Bench')
        ->and($unknownCode)->toBe(2)
        ->and($missingValueCode)->toBe(2);
});

it('reports missing and invalid scenario files', function () {
    [$missingCode] = runCli(['bench', "--scenarios={$this->tempDir}/missing.php"]);
    $invalid = $this->tempDir . '/invalid.php';
    file_put_contents($invalid, '<?php return "invalid";');
    [$invalidCode] = runCli(['bench', "--scenarios={$invalid}"]);

    expect($missingCode)->toBe(1)
        ->and($invalidCode)->toBe(1);
});

it('rejects scenario files without Scenario objects', function () {
    $file = $this->tempDir . '/invalid-scenario.php';
    file_put_contents($file, '<?php return ["invalid" => []];');

    [$code] = runCli(['bench', "--scenarios={$file}"]);

    expect($code)->toBe(1);
});

it('reports unreadable or invalid baselines', function () {
    $scenarios = __DIR__ . '/../Fixtures/scenarios.php';
    $missing = $this->tempDir . '/missing.json';
    $invalid = $this->tempDir . '/invalid.json';
    file_put_contents($invalid, 'not json');

    [$missingCode] = runCliQuietly(['bench', "--scenarios={$scenarios}", "--baseline={$missing}"]);
    [$invalidCode] = runCli(['bench', "--scenarios={$scenarios}", "--baseline={$invalid}"]);

    expect($missingCode)->toBe(1)
        ->and($invalidCode)->toBe(1);
});

it('reports save failures', function () {
    $scenarios = __DIR__ . '/../Fixtures/scenarios.php';

    [$code] = runCliQuietly(['bench', "--scenarios={$scenarios}", "--save={$this->tempDir}/missing/report.json"]);

    expect($code)->toBe(1);
});

it('detects the package name from composer.json', function () {
    $scenarios = __DIR__ . '/../Fixtures/scenarios.php';

    [$code, $output] = runCli(['bench', "--scenarios={$scenarios}", '--iterations=1', '--samples=1', '--warmup=0']);

    expect($code)->toBe(0)
        ->and($output)->toContain('stougeiro/bench');
});

it('falls back to unknown when composer.json is absent', function () {
    $scenarios = __DIR__ . '/../Fixtures/scenarios.php';
    $old = getcwd();
    chdir($this->tempDir);

    try {
        [$code, $output] = runCli(['bench', "--scenarios={$scenarios}", '--iterations=1', '--samples=1', '--warmup=0']);
    } finally {
        chdir($old);
    }

    expect($code)->toBe(0)
        ->and($output)->toContain('Package: unknown');
});

it('filters scenarios from the command line', function () {
    $scenarios = __DIR__ . '/../Fixtures/scenarios.php';

    [$code, $output] = runCli(['bench', "--scenarios={$scenarios}", '--filter=ok', '--iterations=1', '--samples=1', '--warmup=0']);

    expect($code)->toBe(0)
        ->and($output)->toContain('ok')
        ->and($output)->not->toContain('optional');
});

it('fails when the report cannot be encoded as JSON', function () {
    $scenarios = $this->tempDir . '/invalid-utf8.php';
    file_put_contents($scenarios, "<?php\nuse STDW\\Bench\\Scenario;\nreturn [\"\xFF\" => Scenario::make(run: static fn (mixed \$state, int \$i): mixed => null)];\n");

    [$code] = runCli(['bench', "--scenarios={$scenarios}", '--json']);

    expect($code)->toBe(1);
});
