---
title: Dados da página
description: O bloco opcional no topo do arquivo que define título, posição, endereço e visibilidade da página.
order: 2
key: writing.front-matter
---

# Dados da página

Um bloco YAML bem no topo do arquivo, entre duas linhas com `---`, também chamado de *front matter*:

```md
---
description: Do pedido à nota na caixa de entrada do cliente.
order: 1
---

# Emitir uma nota
```

O bloco é opcional, e todos os campos também. A maioria das páginas só precisa de `description`.

| Campo | Tipo | Sem ele |
|---|---|---|
| [`title`](#title) | texto | O primeiro `# título`, depois o nome do arquivo |
| [`description`](#description) | texto | Sem resumo |
| [`order`](#order) | número inteiro | Os dois dígitos antes do nome do arquivo, depois a ordem alfabética |
| [`hidden`](#hidden) | `true` ou `false` | `false` |
| [`slug`](#slug) | texto sem `/` | O nome do arquivo |
| [`url`](#url) | texto | O caminho do arquivo |
| [`key`](#key) | texto | Sem chave |

## `title`

O nome no menu, na trilha de navegação, na busca e na aba do navegador. O primeiro título do texto costuma bastar. Defina `title` quando o menu precisar de um texto mais curto: a página então mostra os dois, o `title` no topo e o título no conteúdo.

## `description`

Uma linha sobre a página. Aparece abaixo do título, na lista de páginas da seção, nos resultados da busca e na descrição que os buscadores leem.

## `order`

A posição na seção, da menor para a maior. Vale mais que o número no nome do arquivo. Veja [Ordem](organizing.md#ordem).

## `hidden`

`hidden: true` tira a página do menu, da busca e dos links de anterior e próxima. Use em rascunhos ou em páginas que só devem ser abertas por um link.

> [!CAUTION]
> Oculta não é privada: qualquer pessoa com o endereço abre a página. Para proteger o conteúdo, [restrinja o acesso](../customizing/integration.md#restringir-o-acesso).

## `slug`

Troca a última parte do endereço. Com `slug: nova`, `notas/emitir-uma-nota.md` abre em `/manual/notas/nova`.

## `url`

Troca o caminho inteiro do endereço. Com `url: ajuda/notas`, o mesmo arquivo abre em `/manual/ajuda/notas`, esteja onde estiver.

Use para manter um endereço antigo depois de mover um arquivo. A posição no menu continua seguindo a pasta.

## `key`

Um nome que nunca muda, usado nos [links com `doc()`](links.md#para-um-arquivo-que-pode-mudar-de-lugar). Nomes com pontos, como `notas.emitir`, são fáceis de ler. Uma chave pertence a uma única página do manual, ou a uma página e suas [traduções](languages.md).

## Erros

Uma página com um valor inválido fica fora do manual, e as outras continuam funcionando. O endereço dela mostra um erro, com o arquivo e o motivo enquanto `APP_DEBUG` está ligado. `manual:build` lista todas as páginas inválidas e falha.

`order` precisa ser um número inteiro, `hidden` precisa ser `true` ou `false`, e `slug`, `url` e `key` não podem ficar vazios.

O erro mais comum é um texto com `:` sem aspas:

```yaml
description: "Impostos: como são calculados"
```
