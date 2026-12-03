<?php declare(strict_types=1);

namespace STDW\Bench;

use InvalidArgumentException;


final class Cli
{
    /**
     * @param array<int, string> $argv
     */
    public function run(array $argv): int
    {
        try {
            $options = $this->parse(array_slice($argv, 1));
        } catch (InvalidArgumentException $exception) {
            fwrite(STDERR, $exception->getMessage() . PHP_EOL);

            return 2;
        }

        if ($options['help']) {
            echo $this->help();

            return 0;
        }

        $scenariosFile = $options['scenarios'] ?? 'bench/scenarios.php';

        if ( ! is_file($scenariosFile)) {
            fwrite(STDERR, "Scenario file not found: {$scenariosFile}\n");

            return 1;
        }

        $scenarios = require $scenariosFile;

        if ( ! is_array($scenarios)) {
            fwrite(STDERR, "Scenario file must return an array: {$scenariosFile}\n");

            return 1;
        }

        foreach ($scenarios as $name => $scenario) {
            if ( ! is_string($name) || ! $scenario instanceof Scenario) {
                fwrite(STDERR, "Scenario file must return an array of named Scenario objects: {$scenariosFile}\n");

                return 1;
            }
        }

        /** @var array<string, Scenario> $scenarios */

        $package = $options['package'] ?? $this->detectPackage();
        $harness = new Harness($package);

        $report = $harness->run($scenarios, [
            'filter' => $options['filter'],
            'iterations' => $options['iterations'],
            'samples' => $options['samples'],
            'warmup' => $options['warmup'],
            'include_optional' => $options['include_optional'],
        ]);

        $report['commit'] = $this->commit();
        $report['generated_at'] = gmdate('c');

        if ($options['save'] !== null) {
            $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            if ($json === false || @file_put_contents($options['save'], $json . PHP_EOL) === false) {
                fwrite(STDERR, "Unable to save benchmark report to {$options['save']}.\n");

                return 1;
            }
        }

        if ($options['json']) {
            $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            if ($json === false) {
                fwrite(STDERR, "Unable to encode benchmark report.\n");

                return 1;
            }

            echo $json . PHP_EOL;
        } else {
            $this->writeHumanReport($harness, $report, $options);
        }

        if ($options['baseline'] !== null) {
            $baseline = $this->readBaseline($options['baseline']);

            if ($baseline === null) {
                return 1;
            }

            echo "\nComparison against {$options['baseline']}:\n\n";
            echo $harness->comparison($report, $baseline);
        }

        if ($options['save'] !== null && ! $options['json']) {
            echo "Saved report to {$options['save']}.\n";
        }

        return 0;
    }


    /**
     * @param array<int, string> $args
     * @return array{
     *   filter: string|null,
     *   iterations: int|null,
     *   samples: int|null,
     *   warmup: int|null,
     *   scenarios: string|null,
     *   package: string|null,
     *   save: string|null,
     *   baseline: string|null,
     *   json: bool,
     *   include_optional: bool,
     *   help: bool
     * }
     */
    private function parse(array $args): array
    {
        $options = [
            'filter' => null,
            'iterations' => null,
            'samples' => null,
            'warmup' => null,
            'scenarios' => null,
            'package' => null,
            'save' => null,
            'baseline' => null,
            'json' => false,
            'include_optional' => false,
            'help' => false,
        ];

        for ($i = 0; $i < count($args); $i++) {
            $arg = $args[$i];

            if ($arg === '--json') {
                $options['json'] = true;
                continue;
            }

            if ($arg === '--include-optional') {
                $options['include_optional'] = true;
                continue;
            }

            if ($arg === '--help' || $arg === '-h') {
                $options['help'] = true;
                continue;
            }

            $matched = false;

            foreach (['filter', 'iterations', 'samples', 'warmup', 'scenarios', 'package', 'save', 'baseline'] as $name) {
                $prefix = '--' . $name . '=';

                if (str_starts_with($arg, $prefix)) {
                    $value = substr($arg, strlen($prefix));

                    if ($value === '') {
                        throw new InvalidArgumentException("Option --{$name} requires a value.");
                    }

                    switch ($name) {
                        case 'iterations':
                            $options['iterations'] = (int) $value;
                            break;
                        case 'samples':
                            $options['samples'] = (int) $value;
                            break;
                        case 'warmup':
                            $options['warmup'] = (int) $value;
                            break;
                        case 'filter':
                            $options['filter'] = $value;
                            break;
                        case 'scenarios':
                            $options['scenarios'] = $value;
                            break;
                        case 'package':
                            $options['package'] = $value;
                            break;
                        case 'save':
                            $options['save'] = $value;
                            break;
                        case 'baseline':
                            $options['baseline'] = $value;
                            break;
                    }
                    $matched = true;

                    break;
                }
            }

            if ( ! $matched) {
                throw new InvalidArgumentException("Unknown option: {$arg}");
            }
        }

        return $options;
    }


    /**
     * @param array<string, mixed> $report
     * @param array<string, mixed> $options
     */
    private function writeHumanReport(Harness $harness, array $report, array $options): void
    {
        $environment = is_array($report['environment'] ?? null) ? $report['environment'] : [];

        echo 'Package: ' . $this->stringValue($report['package'] ?? 'unknown') . PHP_EOL;
        echo 'PHP: ' . $this->stringValue($report['php'] ?? PHP_VERSION) . ' (' . $this->stringValue($environment['sapi'] ?? PHP_SAPI) . ')' . PHP_EOL;
        echo 'Commit: ' . ($this->stringValue($report['commit'] ?? '') !== '' ? $this->stringValue($report['commit']) : 'unknown') . PHP_EOL;
        echo 'Generated: ' . $this->stringValue($report['generated_at'] ?? '') . PHP_EOL;
        echo 'Environment: xdebug=' . (($environment['xdebug'] ?? false) ? 'on' : 'off')
            . ' pcov=' . (($environment['pcov'] ?? false) ? 'on' : 'off')
            . ' os=' . $this->stringValue($environment['os'] ?? 'unknown') . PHP_EOL . PHP_EOL;

        echo $harness->table($report);
    }


    /**
     * @return array<string, mixed>|null
     */
    private function readBaseline(string $path): ?array
    {
        $json = @file_get_contents($path);

        if ($json === false) {
            fwrite(STDERR, "Unable to read baseline file {$path}.\n");

            return null;
        }

        $baseline = json_decode($json, true);

        if ( ! is_array($baseline)) {
            fwrite(STDERR, "Baseline file {$path} is not valid JSON.\n");

            return null;
        }

        /** @var array<string, mixed> $baseline */

        return $baseline;
    }


    private function detectPackage(): string
    {
        $file = getcwd() . '/composer.json';

        if ( ! is_file($file)) {
            return 'unknown';
        }

        $composer = json_decode((string) file_get_contents($file), true);

        return is_array($composer) && is_string($composer['name'] ?? null) ? $composer['name'] : 'unknown';
    }


    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function commit(): string
    {
        return trim((string) @shell_exec('git rev-parse --short HEAD 2>/dev/null'));
    }


    private function help(): string
    {
        return implode(PHP_EOL, [
            'Simple Bench — exploratory benchmark harness.',
            '',
            'Usage: bench --scenarios=bench/scenarios.php [options]',
            '',
            'Options:',
            '  --package=name',
            '  --scenarios=file.php',
            '  --filter=text',
            '  --iterations=N',
            '  --samples=N',
            '  --warmup=N',
            '  --save=file.json',
            '  --baseline=file.json',
            '  --include-optional',
            '  --json',
            '  --help',
        ]) . PHP_EOL;
    }
}
