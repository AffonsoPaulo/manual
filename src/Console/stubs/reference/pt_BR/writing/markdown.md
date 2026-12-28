---
title: Markdown
description: Avisos, códigos, tabelas, tarefas e o que fica de fora.
order: 1
key: writing.markdown
---

# Markdown

As páginas aceitam o [Markdown do GitHub](https://github.github.com/gfm/), então o que você já usa em um README funciona aqui.

## Avisos

Comece uma citação com o tipo do aviso:

```md
> [!WARNING]
> Uma nota emitida não pode ser editada.
```

> [!NOTE]
> Uma informação útil que as pessoas devem notar.

> [!TIP]
> Uma sugestão para fazer melhor.

> [!IMPORTANT]
> O que as pessoas precisam saber para dar certo.

> [!WARNING]
> Algo que pede atenção para evitar problemas.

> [!CAUTION]
> Um risco com consequências ruins.

Os tipos são sempre em inglês, e o nome aparece no idioma do manual. Uma citação sem tipo aparece como citação comum.

## Códigos

Escreva a linguagem depois dos acentos de abertura para colorir o código e mostrar o rótulo. Use `text` para não colorir:

````md
```php
Invoice::issue($order);
```
````

```php
Invoice::issue($order);
```

## Tabelas

Os dois-pontos na linha separadora definem o alinhamento de cada coluna:

```md
| Plano  | Preço | Ativo |
| ------ | ----: | :---: |
| Básico |    10 |  sim  |
```

| Plano  | Preço | Ativo |
| ------ | ----: | :---: |
| Básico |    10 |  sim  |

## Listas de tarefas

```md
- [x] Cliente cadastrado
- [ ] Nota emitida
```

- [x] Cliente cadastrado
- [ ] Nota emitida

## Títulos

O primeiro `# título` é o título da página. As seções com `##`, `###` e `####` formam o sumário, que aparece quando há duas ou mais.

Todo título tem um link próprio. Aponte para ele de [outra página](links.md#para-uma-parte-do-texto) ou copie o endereço do `#` ao lado do título.

## HTML

O HTML é removido, porque poderia executar scripts no navegador dos leitores. Para acrescentar recursos ao Markdown, como notas de rodapé, use uma [extensão](../reference/configuration.md#markdown).
