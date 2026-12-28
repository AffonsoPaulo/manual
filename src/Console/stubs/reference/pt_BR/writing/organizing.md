---
title: Organizar as páginas
description: Como as pastas e os nomes dos arquivos viram o menu, os endereços e a ordem de leitura.
order: 3
key: writing.organizing
---

# Organizar as páginas

As pastas são o menu. Não há uma lista de páginas para manter.

```
docs/manual
├── _images/
├── index.md                              /manual
├── 01-notas/
│   ├── index.md                          /manual/notas
│   ├── 01-emitir-uma-nota.md             /manual/notas/emitir-uma-nota
│   └── 02-cancelar-uma-nota.md           /manual/notas/cancelar-uma-nota
└── 02-clientes/
    ├── cadastrar-um-cliente.md           /manual/clientes/cadastrar-um-cliente
    └── documentos/
        └── arquivos-aceitos.md           /manual/clientes/documentos/arquivos-aceitos
```

Cada arquivo é uma página, e cada pasta é uma seção que abre e fecha no menu. Uma seção pode ter outras dentro.

## A página de uma seção

`index.md` é a página da pasta em que está:

- Só com um título, lista as páginas da seção e suas descrições. A lista se atualiza sozinha.
- Com conteúdo, mostra o conteúdo.
- Sem `index.md`, a pasta ainda é uma seção, mas selecioná-la só abre a lista no menu.

O `index.md` da raiz é a página inicial. Sem ele, o manual abre na primeira página.

## Ordem

Comece o nome do arquivo ou da pasta com dois dígitos, como no exemplo. O número não aparece no menu nem no endereço, e os links podem deixá-lo de fora, então você pode renumerar quando quiser.

Se preferir não renomear os arquivos, defina [`order`](front-matter.md#order) nos dados da página. Para uma seção, defina no `index.md` dela.

As páginas com posição vêm primeiro. As outras seguem em ordem alfabética, com "Passo 2" antes de "Passo 10".

> [!NOTE]
> Só contam como posição dois dígitos seguidos de hífen, sublinhado ou espaço e de uma letra. `2024-relatorio.md`, `404-erro.md` e `2-etapas.md` mantêm o nome. Para manter dois dígitos no endereço, defina [`slug`](front-matter.md#slug).

## Endereços

O endereço é o caminho do arquivo, sem `.md`. Quando precisar de outro, use [`slug`](front-matter.md#slug) para a última parte ou [`url`](front-matter.md#url) para o caminho inteiro.

Se dois arquivos levam ao mesmo endereço, o primeiro em ordem alfabética fica com ele. O outro fica de fora, e `manual:build` falha.

Alguns endereços são do pacote: `_images/…`, `_manual/search.json` e `_manual/assets/…`. Em um manual com [vários idiomas](languages.md), o parâmetro `?manual_language=` também é.

## Anterior e próxima

Os links no fim de cada página seguem a ordem do menu, de uma seção para a outra, então o manual pode ser lido do começo ao fim. As páginas [ocultas](front-matter.md#hidden) são puladas.

## Sugestões

- Dê às seções nomes do que as pessoas querem fazer, como *Notas* e *Clientes*, e não dos módulos do código.
- Trate de uma tarefa por página, com um título que as pessoas buscariam: *Cancelar uma nota* em vez de *Módulo de cancelamento*.
- Escreva uma `description` em todas as páginas. É ela que torna úteis as listas das seções e os resultados da busca.
