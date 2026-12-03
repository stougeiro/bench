# Simple Bench — Uso

O Simple Bench é uma ferramenta exploratória de medição. Ele responde “quanto
custa este cenário?” e “isso mudou?”. Não impõe thresholds e não é um gate de CI.

## 1. Instalação

```bash
composer require --dev stougeiro/bench
```

## 2. Criar um arquivo de cenários

Crie `bench/scenarios.php` no seu pacote:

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

A chave do array é o nome do cenário exibido pela CLI. Todo valor deve ser uma
instância de `Scenario`.

## 3. Ciclo de vida do cenário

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

- `run` é obrigatório.
- `setup` roda uma vez por amostra, fora da janela medida.
- `teardown` roda uma vez por amostra, fora da janela medida.
- `warmup` roda antes das iterações medidas.
- `iterations` é o número de chamadas medidas por amostra.
- `samples` é o número de medições independentes.
- `optional: true` pula o cenário a menos que `--include-optional` seja usado.

## 4. Fixtures

Mantenha setup/teardown legíveis com uma classe de fixture pequena:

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

Cenário:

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

Fixtures são específicas do pacote. Coloque em `bench/Support/` e adicione mapeamento
de autoload dev se necessário.

## 5. Cenários repetidos

Quando vários cenários compartilham um template, gere com uma função:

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

| Opção | Descrição |
|---|---|
| `--scenarios=file.php` | Arquivo de cenários; padrão `bench/scenarios.php` |
| `--package=name` | Nome do pacote no relatório |
| `--filter=text` | Executa cenários com nome correspondente |
| `--iterations=N` | Sobrescreve iterações |
| `--samples=N` | Sobrescreve amostras |
| `--warmup=N` | Sobrescreve warmup |
| `--save=file.json` | Salva o relatório |
| `--baseline=file.json` | Compara com relatório salvo |
| `--include-optional` | Inclui cenários opcionais |
| `--json` | Exibe JSON |
| `--help` | Mostra ajuda |

## 7. Lendo os resultados

- `avg_ms`: tempo médio por operação dentro das amostras.
- `median_ms`: mediana das médias das amostras.
- `p95_ms`: percentil 95 das médias das amostras.
- `ops_per_sec`: throughput derivado de `avg_ms`.
- `peak KB` e `delta KB`: pico do processo e delta observado de memória, em KB.

Resultados submicrossegundo são direcionais. Aumente iterações/amostras antes de
tirar conclusões.

## 8. Comparação de baseline

Salve um baseline:

```bash
composer bench -- --save=bench-baseline.json
```

Compare depois:

```bash
composer bench -- --baseline=bench-baseline.json
```

A comparação só faz sentido na mesma máquina e versão do PHP. Arquivos de
baseline são locais; não os versione.

## 9. Regras de medição

- Desligue PCOV e Xdebug.
- Use a mesma máquina/PHP para comparações.
- Meça as verificações de segurança; nunca as remova para melhorar números.
- Trate o benchmark como observação, não como gate de CI.
- Mantenha cenários determinísticos e limpe recursos temporários.

## 10. Fluxo para agentes

Quando for solicitado adicionar um benchmark a um pacote:

1. Leia este arquivo por completo.
2. Localize o `composer.json` do pacote e confirme que `stougeiro/bench` está
   em `require-dev`.
3. Crie ou atualize `bench/scenarios.php`.
4. Use `STDW\Bench\Scenario::make(...)` para todos os cenários.
5. Coloque fixtures reutilizáveis em `bench/Support/` e adicione mapeamento de
   autoload dev.
6. Adicione apenas cenários que exercitem comportamento que vale observar.
7. Inclua caminhos sensíveis à segurança quando relevante, sem contorná-los.
8. Adicione o script Composer:

   ```json
   "bench": "@php vendor/bin/bench --scenarios=bench/scenarios.php --package=vendor/package"
   ```

9. Rode `composer bench` e confirme que todos os cenários executam.
10. Rode a suíte normal e a cobertura do pacote; não as enfraqueça.
11. Não adicione thresholds, jobs de CI ou fail-on-regression.
12. Relate os cenários adicionados e qualquer número suspeito.

Guardrails para agentes:

- Não use o formato antigo baseado em arrays.
- Não edite arquivos de baseline gerados.
- Não faça benchmark de código que exija credenciais de produção ou dados reais.
- Prefira diretórios temporários e recursos fake/in-memory.
- Mantenha nomes de cenário minúsculos e separados por ponto, ex. `session.start`.
