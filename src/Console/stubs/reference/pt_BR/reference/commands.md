---
title: Comandos
description: Todos os comandos Artisan e suas opções.
order: 2
key: reference.commands
---

# Comandos

As mensagens dos comandos são em inglês.

## `manual:init`

Cria as primeiras páginas, no idioma da aplicação. Com vários [`languages`](../writing/languages.md), em cada um deles.

| Opção | O que faz |
|---|---|
| `--reference` | Cria estas páginas de consulta, em português do Brasil ou inglês, em vez das páginas iniciais |
| `--force` | Substitui os arquivos que já existem. Sem ela, eles são pulados |

## `manual:make`

Cria uma página. O nome pode ser um título ou um caminho, com pastas:

```bash
php artisan manual:make "notas/Emitir uma nota" --order=1
```

O título vira um nome de arquivo limpo, `notas/emitir-uma-nota.md`. Se a pasta tem um [número](../writing/organizing.md#ordem), como em `01-notas`, a página vai para ela.

| Opção | O que faz |
|---|---|
| `--title=` | Define o título, quando não é o nome |
| `--description=` | Define a [`description`](../writing/front-matter.md#description) |
| `--order=` | Define a [`order`](../writing/front-matter.md#order) |
| `--slug=` | Define o [`slug`](../writing/front-matter.md#slug) |
| `--url=` | Define a [`url`](../writing/front-matter.md#url) |
| `--key=` | Define a [`key`](../writing/front-matter.md#key) |
| `--hidden` | Cria a página [oculta](../writing/front-matter.md#hidden) |
| `--language=` | Escolhe um dos `languages`. Sem ela, o da aplicação |
| `--force` | Substitui a página, se ela existir |

## `manual:build`

Confere todas as páginas e prepara o cache. Use em cada [deploy](../production/deploy.md) e nos seus testes:

```
Manual build complete: 23 documents scanned, 23 visible, 23 cached pages, 23 search documents.
```

| O que encontra | Resultado |
|---|---|
| Páginas inválidas: dados da página, endereço ou `key` repetidos, função sem correspondência | Falha, com código de saída diferente de zero |
| Links quebrados, também para seções | Aviso |
| Imagens que não existem ou com diferença entre maiúsculas e minúsculas | Aviso |
| Páginas sem tradução, com vários idiomas | Lista |
| Pastas de idiomas com nome fora do padrão | Aviso |

## `manual:clear`

Remove o cache do manual, inclusive o de versões antigas, e nada mais do store. As mudanças nos arquivos não precisam dele. Use depois de mudar algo que o pacote não tem como notar, como o código de uma extensão de Markdown sua.
