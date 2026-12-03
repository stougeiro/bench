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
um número mudou. Use para observação e comparação, não como teste de regressão
bloqueante.

## ✨ Recursos

- **Contrato de cenário simples**  
  Defina callbacks de setup, execução e teardown em um arquivo PHP.

- **Métricas comparáveis**  
  Média, mediana, p95, mínimo/máximo, ops/s, pico de memória e delta de memória.

- **Saída humana e JSON**  
  Tabela legível para exploração; JSON estável para salvar e comparar baselines.

- **Comparação de baseline**  
  Compare uma execução atual com um JSON anterior na mesma máquina/PHP.

- **Cenários opcionais**  
  Pule cenários caros ou com efeitos colaterais, a menos que sejam pedidos.

- **Sem dependências de runtime**  
  Usa apenas `hrtime()` e funções de memória do PHP.

## 📦 Instalação

Instale como dependência de desenvolvimento:

```bash
composer require --dev stougeiro/bench
```

## 🚀 Uso

Crie `bench/scenarios.php` no seu pacote:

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
composer bench -- --include-optional
```

## Contrato de cenário

```php
[
    'name' => [
        'iterations' => 1000,   // opcional, padrão 1000
        'samples' => 5,         // opcional, padrão 5
        'warmup' => 10,         // opcional, padrão 10
        'optional' => false,    // opcional, ignorado por padrão
        'setup' => fn (): mixed => prepare(),
        'run' => fn (mixed $state, int $i): mixed => operation($state),
        'teardown' => fn (mixed $state): void => cleanup($state),
    ],
];
```

`setup` e `teardown` rodam fora da janela medida. Use-os para diretórios
temporários, handlers, fixtures e limpeza.

## Opções da CLI

| Opção | Descrição |
|---|---|
| `--scenarios=file.php` | Caminho do arquivo de cenários; padrão `bench/scenarios.php` |
| `--package=name` | Nome do pacote exibido no relatório |
| `--filter=text` | Executa apenas cenários cujo nome contém o texto |
| `--iterations=N` | Sobrescreve iterações |
| `--samples=N` | Sobrescreve número de amostras |
| `--warmup=N` | Sobrescreve warmup |
| `--save=file.json` | Salva o relatório atual |
| `--baseline=file.json` | Compara com um relatório anterior |
| `--include-optional` | Inclui cenários opcionais |
| `--json` | Exibe JSON em vez de tabela |
| `--help` | Mostra ajuda |

## Regras de medição

- Rode com PCOV e Xdebug desligados.
- Compare apenas na mesma máquina e versão do PHP.
- Trate resultados submicrossegundo como direcionais; aumente amostras/iterações.
- Mantenha baselines locais; não versione resultados específicos de máquina.
- Leia os resultados por **segurança → performance**: meça o custo das proteções,
  nunca as remova apenas para melhorar um número.

## 🧠 Por quê?

Trabalho de performance precisa de um ponto de partida, não de um gate
prematuro. O Simple Bench oferece uma forma pequena e previsível de medir
cenários e comparar execuções sem adicionar um framework de benchmark ou forçar
thresholds no CI.

Se um número parecer suspeito, melhore o cenário e repita a medição antes de
alterar o código de produção.

## 🤝 Contribuições

Contribuições são bem-vindas.
Fique à vontade para abrir issues ou enviar pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
