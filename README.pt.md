[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# Simple Bench

Um harness de benchmark exploratório, leve e sem dependências, para bibliotecas
PHP. Ele mede cenários, reporta métricas comparáveis e ajuda a identificar
gargalos e avaliar tradeoffs de segurança/performance.

O Simple Bench **não** é um gate de CI. Não tem thresholds e nunca falha porque
um número mudou.

📘 **Guia detalhado:** [USAGE.pt.md](USAGE.pt.md)

## ✨ Recursos

- **Objeto `Scenario` simples** — setup, run, teardown, iterações, amostras e
  cenário opcional em um único valor legível.
- **Métricas comparáveis** — média, mediana, p95, mínimo/máximo, ops/s, pico de
  memória e delta de memória.
- **Saída humana e JSON** — tabelas para exploração, JSON para baselines.
- **Comparação de baseline** — compare execuções na mesma máquina e PHP.
- **Cenários opcionais** — pule cenários caros ou com efeitos colaterais.
- **Sem dependências de runtime** — usa apenas funções de tempo e memória do PHP.

## 📦 Instalação

```bash
composer require --dev stougeiro/bench
```

## 🚀 Início rápido

Crie `bench/scenarios.php`:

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

Adicione um script Composer:

```json
"scripts": {
  "bench": "@php vendor/bin/bench --scenarios=bench/scenarios.php --package=your/package"
}
```

Execute:

```bash
composer bench
composer bench -- --filter=example
composer bench -- --json
composer bench -- --save=bench-baseline.json
composer bench -- --baseline=bench-baseline.json
```

## 🧩 Formato do cenário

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

`setup` e `teardown` rodam fora da janela medida. Use-os para diretórios
temporários, handlers, fixtures e limpeza.

Veja [USAGE.pt.md](USAGE.pt.md) para ciclo de vida, fixtures, cenários
repetidos, comparação de baseline e fluxo para agentes.

## 🧠 Por quê?

Trabalho de performance precisa de um ponto de partida, não de um gate
prematuro. O Simple Bench oferece uma forma pequena e previsível de medir
cenários e comparar execuções sem adicionar um framework de benchmark ou forçar
thresholds no CI.

## 🤝 Contribuições

Contribuições são bem-vindas.
Fique à vontade para abrir issues ou enviar pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
